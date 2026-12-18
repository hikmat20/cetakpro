<?php

namespace Tests\Feature;

use App\Mail\QuoteReceived;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuoteTrackingReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        Storage::fake('local');
    }

    private function paidOrder(?User $customer = null): Order
    {
        $customer ??= User::factory()->create(['email' => 'budi@example.com']);
        $this->actingAs($customer)->post('/keranjang', ['product' => 'kartu-nama', 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add']);
        $this->post('/checkout', [
            'penerima' => 'Budi', 'hp' => '081234567890', 'prov' => 'Jawa Barat', 'kota' => 'Bandung',
            'kec' => 'Coblong', 'pos' => '40132', 'almt' => 'Jl. Dago 1', 'kurir' => 'reguler', 'bayar' => 'va', 'agree' => '1',
        ]);
        $order = Order::latest('id')->firstOrFail();
        app(OrderService::class)->markPaid($order);
        auth()->logout();

        return $order->fresh();
    }

    public function test_minta_penawaran_dari_produk_dan_email_ke_pemilik(): void
    {
        User::factory()->create(['role' => 'owner', 'email' => 'boss@example.com']);

        $this->get('/produk/kartu-nama')->assertSee('Minta Penawaran untuk Jumlah Besar');
        $this->get('/penawaran')->assertOk();

        $this->post('/penawaran', ['name' => '', 'whatsapp' => '12', 'email' => 'x', 'needs' => 'a'])
            ->assertSessionHasErrors(['name', 'whatsapp', 'email', 'needs']);

        $this->post('/penawaran', [
            'product' => 'kartu-nama', 'spec' => 'Art Carton 260 · Doff', 'name' => 'Sari', 'whatsapp' => '081234567890',
            'email' => 'sari@example.com', 'needs' => '5.000 box untuk kantor cabang, butuh 2 minggu.',
            'file' => UploadedFile::fake()->create('logo.pdf', 100),
        ])->assertRedirect('/penawaran?produk=kartu-nama')->assertSessionHas('quote_number');

        $quote = QuoteRequest::firstOrFail();
        $this->assertSame('Kartu Nama Premium', $quote->product_name);
        $this->assertSame('new', $quote->status);
        $this->assertMatchesRegularExpression('/^PN-\d{4}-0001$/', $quote->number);
        Storage::disk('local')->assertExists($quote->file_path);
        Mail::assertQueued(QuoteReceived::class, fn ($m) => $m->hasTo('boss@example.com'));
    }

    public function test_bot_yang_mengisi_kolom_tersembunyi_ditolak(): void
    {
        $this->post('/penawaran', ['name' => 'Bot', 'whatsapp' => '081234567890', 'email' => 'b@x.com', 'needs' => 'Spam spam spam spam', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');
        $this->assertSame(0, QuoteRequest::count());
    }

    public function test_admin_menindaklanjuti_penawaran(): void
    {
        $quote = QuoteRequest::create(['number' => 'PN-2612-0001', 'name' => 'Sari', 'whatsapp' => '081234567890', 'email' => 's@x.com', 'needs' => 'Banyak']);
        $this->actingAs(User::factory()->create(['role' => 'operator']));

        $this->get('/admin/penawaran')->assertOk()->assertSee('PN-2612-0001');
        $this->get('/admin/penawaran/PN-2612-0001')->assertOk()->assertSee('https://wa.me/6281234567890', false);
        $this->put('/admin/penawaran/PN-2612-0001', ['status' => 'quoted', 'quoted_price' => 2500000, 'admin_note' => 'Kirim via WA'])->assertRedirect();
        $this->assertSame('quoted', $quote->fresh()->status);
        $this->get('/admin/penawaran/PN-2612-0001/unduh')->assertNotFound();
    }

    public function test_lacak_pesanan_tanpa_login(): void
    {
        $order = $this->paidOrder();

        $this->get('/lacak')->assertOk();
        $this->get('/lacak?no='.strtolower($order->number).'&email=BUDI@example.com')->assertOk()
            ->assertSee('Pesanan #'.$order->number)->assertSee('Dibayar')->assertDontSee('Jl. Dago 1');
        $this->get('/lacak?no='.$order->number.'&email=orang@lain.com')->assertOk()->assertSee('Pesanan tidak ditemukan');
        $this->get('/lacak?no=CP-0000-0000&email=budi@example.com')->assertSee('Pesanan tidak ditemukan');
    }

    public function test_daftar_dan_detail_pelanggan(): void
    {
        $customer = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.com']);
        $order = $this->paidOrder($customer);
        $this->actingAs(User::factory()->create(['role' => 'owner']));

        $this->get('/admin/pelanggan')->assertOk()->assertSee('Budi Santoso');
        $this->get('/admin/pelanggan?urut=belanja&q=budi')->assertOk()->assertSee('Budi Santoso');
        $this->get('/admin/pelanggan/'.$customer->id)->assertOk()->assertSee($order->number);

        $admin = User::factory()->create(['role' => 'owner']);
        $this->get('/admin/pelanggan/'.$admin->id)->assertNotFound();
    }

    public function test_laporan_penjualan(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(User::factory()->create(['role' => 'owner']));

        $this->get('/admin/laporan')->assertOk()->assertSee('Kartu Nama Premium')
            ->assertSee(\App\Support\Format::rupiah($order->total));
        $this->get('/admin/laporan?dari=2020-01-01&sampai=2020-01-31')->assertOk()->assertSee('Belum ada penjualan');

        $csv = $this->get('/admin/laporan/ekspor')->assertOk()->streamedContent();
        $this->assertStringContainsString('Kartu Nama Premium', $csv);

        $this->actingAs(User::factory()->create(['role' => 'operator']))->get('/admin/laporan')->assertForbidden();
    }
}

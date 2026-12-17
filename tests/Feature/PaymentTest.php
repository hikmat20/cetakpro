<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        $this->user = User::factory()->create();
    }

    private function order(string $method = 'va'): Order
    {
        $this->actingAs($this->user)->post('/keranjang', [
            'product' => 'kartu-nama', 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add',
        ]);
        $this->post('/checkout', [
            'penerima' => 'Budi', 'hp' => '081234567890', 'prov' => 'Jawa Barat', 'kota' => 'Bandung',
            'kec' => 'Coblong', 'pos' => '40132', 'almt' => 'Jl. Dago 1', 'kurir' => 'reguler',
            'bayar' => $method, 'agree' => '1',
        ]);

        return Order::firstOrFail();
    }

    public function test_halaman_pembayaran_menampilkan_metode(): void
    {
        $va = $this->order('va');
        $this->get('/pembayaran/'.$va->number)->assertOk()->assertSee('Virtual Account')->assertSee('Bayar dalam');
        $this->get('/pembayaran/'.$va->number.'?bank=2')->assertOk()->assertSee('Nomor Virtual Account BRI');
    }

    public function test_qris_ewallet_dan_kartu(): void
    {
        foreach (['qris' => 'Scan dengan aplikasi', 'ewallet' => 'GoPay', 'card' => 'Kartu Kredit'] as $method => $text) {
            Order::query()->delete();
            $order = $this->order($method);
            $this->get('/pembayaran/'.$order->number)->assertOk()->assertSee($text);
        }
    }

    public function test_pesanan_orang_lain_tidak_bisa_dilihat(): void
    {
        $order = $this->order();

        $this->actingAs(User::factory()->create())->get('/pembayaran/'.$order->number)->assertNotFound();
        $this->get('/pesanan/'.$order->number)->assertNotFound();
        auth()->logout();
        $this->get('/pembayaran/'.$order->number)->assertRedirect('/masuk');
    }

    public function test_tombol_simulasi_menandai_lunas(): void
    {
        config(['shop.simulate_payment' => true]);
        $order = $this->order();

        $this->post('/pembayaran/'.$order->number.'/simulasi')->assertRedirect('/pesanan/'.$order->number);

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('paid', $order->payment->status);
        $this->assertCount(2, $order->logs);
        $this->get('/pesanan/'.$order->number)->assertOk()->assertSee('Pembayaran dikonfirmasi');
    }

    public function test_simulasi_dimatikan_di_produksi(): void
    {
        config(['shop.simulate_payment' => false]);
        $order = $this->order();

        $this->post('/pembayaran/'.$order->number.'/simulasi')->assertNotFound();
        $this->get('/pembayaran/'.$order->number)->assertDontSee('Saya Sudah Bayar');
    }

    public function test_webhook_butuh_tanda_tangan_valid(): void
    {
        config(['shop.webhook_secret' => 'rahasia']);
        $order = $this->order();
        $body = json_encode(['order_number' => $order->number, 'status' => 'paid', 'reference' => 'TRX-1']);

        $this->call('POST', '/webhook/pembayaran', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => 'salah'], $body)
            ->assertForbidden();
        $this->assertSame('pending_payment', $order->fresh()->status);

        $signature = hash_hmac('sha256', $body, 'rahasia');
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $signature];
        $this->call('POST', '/webhook/pembayaran', [], [], [], $server, $body)->assertOk();
        // Dikirim dua kali tetap aman
        $this->call('POST', '/webhook/pembayaran', [], [], [], $server, $body)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('TRX-1', $order->payment->reference);
        $this->assertCount(2, $order->logs);
    }

    public function test_webhook_nonaktif_tanpa_secret(): void
    {
        config(['shop.webhook_secret' => null]);
        $this->postJson('/webhook/pembayaran', [])->assertStatus(503);
    }

    public function test_pesanan_kedaluwarsa(): void
    {
        $order = $this->order();
        $other = Order::create(['number' => 'CP-9999-0001'] + $order->only([
            'user_id', 'subtotal', 'discount', 'shipping_cost', 'service_fee', 'total', 'courier_code', 'courier_label',
            'payment_method', 'recipient_name', 'recipient_phone', 'province', 'city', 'district', 'postal_code', 'address',
        ]) + ['status' => 'pending_payment', 'expires_at' => now()->addHour()]);

        $order->update(['expires_at' => now()->subMinute()]);

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame('expired', $order->fresh()->status);
        $this->assertSame('expired', $order->fresh()->payment->status);
        $this->assertSame('pending_payment', $other->fresh()->status);
        $this->assertSame(0, app(OrderService::class)->expireOverdue());
    }

    public function test_daftar_pesanan_dan_lacak(): void
    {
        $order = $this->order();

        $this->get('/pesanan')->assertOk()->assertSee($order->number)->assertSee('Menunggu pembayaran');
        $this->get('/lacak')->assertRedirect('/pesanan');
    }
}

<?php

namespace Tests\Feature;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
    }

    private function addToCart(string $slug = 'kartu-nama', array $extra = []): void
    {
        $this->post('/keranjang', array_merge([
            'product' => $slug, 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add',
        ], $extra));
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'penerima' => 'Budi Santoso', 'hp' => '081234567890',
            'prov' => 'Jawa Barat', 'kota' => 'Bandung', 'kec' => 'Coblong', 'pos' => '40132',
            'almt' => 'Jl. Dago No. 1, RT 01/RW 02',
            'kurir' => 'reguler', 'bayar' => 'va', 'agree' => '1',
            'nama' => 'Budi Santoso', 'email' => 'budi@example.com', 'wa' => '081234567890', 'sandi' => 'rahasia123',
        ], $override);
    }

    public function test_tamu_checkout_membuat_akun_pesanan_dan_login(): void
    {
        $this->addToCart('kartu-nama');
        $this->addToCart('kaos-dtf');

        $this->post('/checkout', $this->payload())->assertRedirect();

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('081234567890', $user->phone);

        $order = Order::with('items', 'payment', 'logs')->firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('pending_payment', $order->status);
        $this->assertCount(2, $order->items);
        // 45.000 + 79.000 + ongkir Reguler 18.000 + layanan 2.500
        $this->assertSame(124000, $order->subtotal);
        $this->assertSame(144500, $order->total);
        $this->assertSame('pending', $order->payment->status);
        $this->assertSame($order->total, $order->payment->amount);
        $this->assertCount(1, $order->logs);
        // Riwayat memakai zona waktu aplikasi yang sama dengan pesanan
        $this->assertLessThan(120, abs($order->logs->first()->created_at->diffInSeconds($order->created_at)));
        $this->assertMatchesRegularExpression('/^CP-\d{4}-\d{4}$/', $order->number);

        Mail::assertQueued(OrderPlaced::class);
        // Keranjang terpilih sudah dipindah ke pesanan
        $this->get('/keranjang')->assertSee('Keranjang Anda masih kosong');
    }

    public function test_hanya_produk_terpilih_yang_dipesan(): void
    {
        $this->addToCart('kartu-nama');
        $this->addToCart('kaos-dtf');
        $ids = collect(session('cart.items'))->pluck('id');
        $this->post('/keranjang/pilih', ['selected' => [$ids[0]]]);

        $this->post('/checkout', $this->payload())->assertRedirect();

        $this->assertCount(1, Order::first()->items);
        $this->assertCount(1, session('cart.items'));
    }

    public function test_pengguna_masuk_tidak_perlu_data_akun(): void
    {
        $user = User::factory()->create(['email' => 'lama@example.com']);
        $this->actingAs($user);
        $this->addToCart();

        $data = $this->payload();
        unset($data['nama'], $data['email'], $data['wa'], $data['sandi']);

        $this->post('/checkout', $data)->assertRedirect();

        $this->assertSame($user->id, Order::firstOrFail()->user_id);
        $this->assertSame(1, User::count());
    }

    public function test_email_yang_sudah_terdaftar_diminta_masuk(): void
    {
        User::factory()->create(['email' => 'budi@example.com']);
        $this->addToCart();

        $this->post('/checkout', $this->payload())->assertSessionHasErrors(['email']);
        $this->assertSame(0, Order::count());
    }

    public function test_validasi_kolom_wajib(): void
    {
        $this->addToCart();

        $this->post('/checkout', [])->assertSessionHasErrors(['penerima', 'hp', 'prov', 'kota', 'kec', 'pos', 'almt', 'kurir', 'bayar', 'agree', 'nama', 'email', 'wa', 'sandi']);
        $this->post('/checkout', $this->payload(['sandi' => 'pendek']))->assertSessionHasErrors('sandi');
        $this->post('/checkout', $this->payload(['pos' => '123']))->assertSessionHasErrors('pos');
        $this->post('/checkout', $this->payload(['kota' => 'Surabaya']))->assertSessionHasErrors('kota');
    }

    public function test_kurir_same_day_hanya_untuk_kota_tertentu(): void
    {
        $this->addToCart();

        $this->post('/checkout', $this->payload(['prov' => 'Jawa Timur', 'kota' => 'Surabaya', 'kurir' => 'sameday']))
            ->assertSessionHasErrors('kurir');
        $this->assertSame(0, Order::count());

        $this->post('/checkout', $this->payload(['kurir' => 'sameday']))->assertRedirect();
        $this->assertSame(45000, Order::first()->shipping_cost);
    }

    public function test_kode_promo_memberi_diskon_di_server(): void
    {
        $this->addToCart('kartu-nama');

        $this->post('/checkout', $this->payload(['promo' => 'cetakbaru']))->assertRedirect();

        $order = Order::first();
        $this->assertSame(4500, $order->discount); // 10% dari 45.000
        $this->assertSame('CETAKBARU', $order->promo_code);
        $this->assertSame(45000 - 4500 + 18000 + 2500, $order->total);
    }

    public function test_kode_promo_salah_ditolak(): void
    {
        $this->addToCart();

        $this->post('/checkout', $this->payload(['promo' => 'ASAL']))->assertSessionHasErrors('promo');
        $this->assertSame(0, Order::count());

        $this->postJson('/checkout/promo', ['code' => 'CETAKBARU'])->assertJson(['valid' => true, 'percent' => 10]);
        $this->postJson('/checkout/promo', ['code' => 'ASAL'])->assertJson(['valid' => false]);
    }

    public function test_checkout_tanpa_produk_terpilih_tidak_membuat_pesanan(): void
    {
        $this->post('/checkout', $this->payload())->assertRedirect('/keranjang');
        $this->assertSame(0, Order::count());
    }
}

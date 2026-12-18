<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class XenditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        config([
            'shop.gateway' => 'xendit',
            'shop.xendit.secret_key' => 'xnd_development_test',
            'shop.xendit.callback_token' => 'token-rahasia',
        ]);
    }

    private function invoiceFake(int $status = 200): void
    {
        Http::fake([
            'api.xendit.co/v2/invoices' => Http::response([
                'id' => 'inv-123', 'status' => 'PENDING',
                'invoice_url' => 'https://checkout.xendit.co/web/inv-123', 'expiry_date' => now()->addDay()->toIso8601String(),
            ], $status),
        ]);
    }

    private function checkout(): \Illuminate\Testing\TestResponse
    {
        $this->post('/keranjang', ['product' => 'kartu-nama', 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add']);

        return $this->post('/checkout', [
            'penerima' => 'Budi', 'hp' => '081234567890', 'prov' => 'Jawa Barat', 'kota' => 'Bandung',
            'kec' => 'Coblong', 'pos' => '40132', 'almt' => 'Jl. Dago 1', 'kurir' => 'reguler', 'agree' => '1',
            'nama' => 'Budi', 'email' => 'budi@example.com', 'wa' => '081234567890', 'sandi' => 'rahasia123',
        ]);
    }

    private function paidOrder(): Order
    {
        $this->invoiceFake();
        $this->checkout();
        auth()->logout();

        return Order::firstOrFail();
    }

    public function test_checkout_membuat_invoice_xendit(): void
    {
        $this->invoiceFake();

        $this->checkout()->assertRedirect();

        $order = Order::with('payment')->firstOrFail();
        $this->assertSame('xendit', $order->payment->gateway);
        $this->assertSame('inv-123', $order->payment->reference);
        $this->assertSame($order->total, $order->payment->amount);

        Http::assertSent(function (Request $request) use ($order) {
            return $request->url() === 'https://api.xendit.co/v2/invoices'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('xnd_development_test:'))
                && $request['external_id'] === $order->number
                && $request['amount'] === $order->total
                && $request['invoice_duration'] === 86400;
        });

        $this->get('/pembayaran/'.$order->number)->assertOk()
            ->assertSee('https://checkout.xendit.co/web/inv-123', false)
            ->assertSee('Bayar lewat Xendit');
    }

    public function test_gagal_membuat_invoice_membatalkan_pesanan_dan_akun(): void
    {
        $this->invoiceFake(500);

        $this->checkout()->assertSessionHasErrors('bayar');

        $this->assertSame(0, Order::count());
        $this->assertSame(0, User::count());
        $this->assertCount(1, session('cart.items'));
    }

    public function test_webhook_tanpa_atau_dengan_token_salah_ditolak(): void
    {
        $order = $this->paidOrder();
        $body = ['external_id' => $order->number, 'status' => 'PAID', 'id' => 'inv-123', 'paid_amount' => $order->total];

        $this->postJson('/webhook/xendit', $body)->assertForbidden();
        $this->postJson('/webhook/xendit', $body, ['x-callback-token' => 'salah'])->assertForbidden();
        $this->assertSame('pending_payment', $order->fresh()->status);

        config(['shop.xendit.callback_token' => null]);
        $this->postJson('/webhook/xendit', $body)->assertStatus(503);
    }

    public function test_webhook_paid_menandai_lunas_dan_aman_diulang(): void
    {
        $order = $this->paidOrder();
        $body = ['external_id' => $order->number, 'status' => 'PAID', 'id' => 'inv-123', 'paid_amount' => $order->total];
        $headers = ['x-callback-token' => 'token-rahasia'];

        $this->postJson('/webhook/xendit', $body, $headers)->assertOk();
        $this->postJson('/webhook/xendit', $body, $headers)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertCount(2, $order->logs);
    }

    public function test_webhook_dengan_nominal_beda_tidak_melunasi(): void
    {
        $order = $this->paidOrder();

        $this->postJson('/webhook/xendit', ['external_id' => $order->number, 'status' => 'PAID', 'paid_amount' => 1000], ['x-callback-token' => 'token-rahasia'])
            ->assertStatus(422);

        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_webhook_expired_dan_pesanan_tidak_dikenal(): void
    {
        $order = $this->paidOrder();
        $headers = ['x-callback-token' => 'token-rahasia'];

        $this->postJson('/webhook/xendit', ['external_id' => 'CP-0000-0000', 'status' => 'PAID'], $headers)->assertNotFound();
        $this->postJson('/webhook/xendit', ['external_id' => $order->number, 'status' => 'EXPIRED'], $headers)->assertOk();

        $this->assertSame('expired', $order->fresh()->status);
    }

    public function test_tombol_cek_status_menyamakan_dengan_xendit(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($order->user);

        // Http::fake menumpuk stub; pakai urutan respons untuk URL yang sama
        Http::fake(['api.xendit.co/v2/invoices/inv-123' => Http::sequence()
            ->push(['id' => 'inv-123', 'status' => 'PENDING'])
            ->push(['id' => 'inv-123', 'status' => 'PAID'])]);
        $this->post('/pembayaran/'.$order->number.'/cek')->assertRedirect();
        $this->assertSame('pending_payment', $order->fresh()->status);

        $this->post('/pembayaran/'.$order->number.'/cek')->assertRedirect('/pesanan/'.$order->number);
        $this->assertSame('paid', $order->fresh()->status);
    }
}

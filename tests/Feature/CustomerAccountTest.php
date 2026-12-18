<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Page;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CatalogSeeder::class, PageSeeder::class]);
        Mail::fake();
        Storage::fake('local');
    }

    private function paidOrder(User $customer): Order
    {
        $this->actingAs($customer)->post('/keranjang', ['product' => 'kartu-nama', 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add']);
        $this->post('/checkout', [
            'penerima' => 'Budi', 'hp' => '081234567890', 'prov' => 'Jawa Barat', 'kota' => 'Bandung',
            'kec' => 'Coblong', 'pos' => '40132', 'almt' => 'Jl. Dago 1', 'kurir' => 'reguler', 'bayar' => 'va', 'agree' => '1',
        ]);
        $order = Order::latest('id')->firstOrFail();
        app(OrderService::class)->markPaid($order);

        return $order->fresh('items');
    }

    public function test_pelanggan_unggah_file_revisi(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder($customer);
        $item = $order->items->first();
        $url = '/pesanan/'.$order->number.'/revisi/'.$item->id;

        // Belum diminta revisi
        $this->post($url, ['file' => UploadedFile::fake()->create('a.pdf', 10)])->assertSessionHasErrors('design');

        app(OrderService::class)->reviewDesign($item, 'revision', 'Resolusi gambar terlalu rendah');
        $this->get('/pesanan/'.$order->number)->assertSee('Resolusi gambar terlalu rendah')->assertSee('Kirim File Revisi');

        $this->post($url, ['file' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('file');
        $this->post($url, ['file' => UploadedFile::fake()->create('kartu-v2.pdf', 200)])->assertRedirect();

        $item->refresh();
        $this->assertSame('pending', $item->design_status);
        $this->assertSame('kartu-v2.pdf', $item->design_file_name);
        $this->assertSame(1, $item->design_revision);
        Storage::disk('local')->assertExists($item->design_file_path);
        $this->assertTrue($order->logs()->where('title', 'File revisi diunggah')->exists());

        // Pelanggan lain tidak bisa
        $this->actingAs(User::factory()->create())->post($url, ['file' => UploadedFile::fake()->create('x.pdf', 10)])->assertNotFound();
    }

    public function test_resi_tampil_untuk_pelanggan(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder($customer);
        $order->update(['status' => 'shipped', 'tracking_number' => 'JP998877']);

        $this->actingAs($customer)->get('/pesanan/'.$order->number)->assertSee('JP998877')->assertSee('data-copy="JP998877"', false);
    }

    public function test_batal_setelah_bayar_perlu_refund(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder($customer);
        $this->actingAs(User::factory()->create(['role' => 'owner']));

        $this->post('/admin/pesanan/'.$order->number.'/batal');
        $this->assertSame('pending', $order->fresh()->refund_status);
        $this->get('/admin/pesanan/'.$order->number)->assertSee('Tandai refund selesai');

        $this->post('/admin/pesanan/'.$order->number.'/refund', [])->assertSessionHasErrors('refund_note');
        $this->post('/admin/pesanan/'.$order->number.'/refund', ['refund_note' => 'Transfer BCA 19 Des']);
        $order->refresh();
        $this->assertSame('done', $order->refund_status);
        $this->assertNotNull($order->refunded_at);

        $this->actingAs($customer)->get('/pesanan/'.$order->number)->assertSee('Dana sudah dikembalikan');
    }

    public function test_batal_sebelum_bayar_tanpa_refund(): void
    {
        $customer = User::factory()->create();
        $order = $this->paidOrder($customer);
        $order->update(['status' => 'pending_payment']);

        app(OrderService::class)->cancel($order);
        $this->assertNull($order->fresh()->refund_status);
    }

    public function test_halaman_info_tampil_dan_bisa_diubah_admin(): void
    {
        $this->get('/halaman/syarat-ketentuan')->assertOk()->assertSee('Syarat &amp; Ketentuan', false)->assertSee('<h2>', false);
        $this->get('/halaman/kebijakan-privasi')->assertOk();
        $this->get('/halaman/tidak-ada')->assertNotFound();
        $this->get('/sitemap.xml')->assertSee(url('/halaman/tentang'), false);

        $this->actingAs(User::factory()->create(['role' => 'owner']));
        $this->get('/admin/halaman')->assertOk()->assertSee('Kebijakan Privasi');
        $page = Page::where('slug', 'tentang')->first();
        $this->get('/admin/halaman/tentang/ubah')->assertOk();
        $this->put('/admin/halaman/tentang', ['title' => 'Tentang Kami', 'slug' => 'tentang', 'body' => "Halo <script>alert(1)</script>\n\n## Visi", 'is_active' => '1'])->assertRedirect();

        $html = $this->get('/halaman/tentang')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('<h2>Visi</h2>', $html);

        $this->put('/admin/halaman/tentang', ['title' => 'Tentang Kami', 'slug' => 'tentang']);
        $this->assertFalse($page->fresh()->is_active);
        auth()->logout();
        $this->get('/halaman/tentang')->assertNotFound();
    }

    public function test_lupa_dan_reset_kata_sandi(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'budi@example.com']);

        $this->get('/lupa-sandi')->assertOk();
        $this->post('/lupa-sandi', ['email' => 'tidak@ada.com'])->assertSessionHas('sent');
        $this->post('/lupa-sandi', ['email' => 'budi@example.com'])->assertSessionHas('sent');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get('/reset-sandi/'.$token.'?email=budi@example.com')->assertOk();
        $this->post('/reset-sandi', ['token' => 'salah', 'email' => 'budi@example.com', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertSessionHasErrors('email');
        $this->post('/reset-sandi', ['token' => $token, 'email' => 'budi@example.com', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])
            ->assertRedirect('/pesanan');

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_ubah_data_akun_dan_kata_sandi(): void
    {
        $user = User::factory()->create(['password' => 'lama12345']);
        User::factory()->create(['email' => 'dipakai@example.com']);
        $this->actingAs($user);

        $this->get('/akun')->assertOk();
        $this->put('/akun', ['name' => 'Budi Baru', 'email' => 'dipakai@example.com'])->assertSessionHasErrors('email');
        $this->put('/akun', ['name' => 'Budi Baru', 'email' => 'budi.baru@example.com', 'phone' => '081299998888'])->assertRedirect();
        $this->assertSame('Budi Baru', $user->fresh()->name);

        $this->put('/akun/sandi', ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasErrors('current_password');
        $this->put('/akun/sandi', ['current_password' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'beda'])->assertSessionHasErrors('password');
        $this->put('/akun/sandi', ['current_password' => 'lama12345', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertRedirect();
        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));

        auth()->logout();
        $this->get('/akun')->assertRedirect('/masuk');
    }
}

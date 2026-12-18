<?php

namespace Tests\Feature;

use App\Mail\OrderStatusChanged;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
        Mail::fake();
        $this->owner = User::factory()->create(['role' => 'owner']);
    }

    private function paidOrder(): Order
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->post('/keranjang', ['product' => 'kartu-nama', 'material' => 0, 'finish' => 0, 'quantity' => 0, 'action' => 'add']);
        $this->post('/checkout', [
            'penerima' => 'Budi', 'hp' => '081234567890', 'prov' => 'Jawa Barat', 'kota' => 'Bandung',
            'kec' => 'Coblong', 'pos' => '40132', 'almt' => 'Jl. Dago 1', 'kurir' => 'reguler', 'bayar' => 'va', 'agree' => '1',
        ]);
        $order = Order::latest('id')->firstOrFail();
        app(\App\Services\OrderService::class)->markPaid($order);

        return $order->fresh('items');
    }

    public function test_tamu_dan_pelanggan_tidak_bisa_masuk_admin(): void
    {
        $this->get('/admin')->assertRedirect('/masuk');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_operator_hanya_dashboard_dan_pesanan(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'operator']));

        $this->get('/admin')->assertOk();
        $this->get('/admin/pesanan')->assertOk();
        $this->get('/admin/penawaran')->assertOk();
        $this->get('/admin/pelanggan')->assertOk();
        foreach (['/admin/laporan', '/admin/produk', '/admin/kategori', '/admin/menu', '/admin/promo', '/admin/halaman', '/admin/seo', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_semua_halaman_pemilik_terbuka(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->owner);

        foreach (['/admin', '/admin/pesanan', '/admin/pesanan/'.$order->number, '/admin/produk', '/admin/produk/baru',
            '/admin/produk/kartu-nama/ubah', '/admin/kategori', '/admin/kategori/banner', '/admin/menu', '/admin/promo',
            '/admin/seo', '/admin/seo/page/home', '/admin/halaman', '/admin/halaman/baru', '/admin/penawaran', '/admin/pelanggan', '/admin/laporan', '/admin/seo/category/kartu', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_login_admin_diarahkan_ke_panel(): void
    {
        User::factory()->create(['email' => 'boss@example.com', 'password' => 'rahasia123', 'role' => 'owner']);

        $this->post('/masuk', ['email' => 'boss@example.com', 'password' => 'rahasia123'])->assertRedirect('/admin');
    }

    public function test_alur_status_desain_produksi_resi(): void
    {
        $order = $this->paidOrder();
        $item = $order->items->first();
        $this->actingAs($this->owner);
        $base = '/admin/pesanan/'.$order->number;

        // Belum boleh produksi sebelum desain disetujui
        $this->post($base.'/maju')->assertRedirect();
        $this->assertSame('design_check', $order->fresh()->status);
        $this->post($base.'/maju')->assertSessionHasErrors('status');

        $this->post($base.'/desain/'.$item->id, ['decision' => 'revision'])->assertSessionHasErrors('note');
        $this->post($base.'/desain/'.$item->id, ['decision' => 'revision', 'note' => 'Resolusi rendah']);
        $this->assertSame('revision', $item->fresh()->design_status);

        $this->post($base.'/desain/'.$item->id, ['decision' => 'approved']);
        $this->post($base.'/maju');
        $this->assertSame('production', $order->fresh()->status);
        $this->post($base.'/maju');
        $this->assertSame('packing', $order->fresh()->status);

        $this->post($base.'/maju')->assertSessionHasErrors('tracking_number');
        $this->post($base.'/maju', ['tracking_number' => 'JP123456']);
        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('JP123456', $order->tracking_number);
        $this->post($base.'/maju');
        $this->assertSame('delivered', $order->fresh()->status);

        Mail::assertQueued(OrderStatusChanged::class, 5);
        $this->post($base.'/batal')->assertSessionHasErrors('status');
    }

    public function test_batal_dan_pesanan_menunggu_bayar_tidak_bisa_dimajukan(): void
    {
        $order = $this->paidOrder();
        $order->update(['status' => 'pending_payment']);
        $this->actingAs($this->owner);

        $this->post('/admin/pesanan/'.$order->number.'/maju')->assertSessionHasErrors('status');
        $this->post('/admin/pesanan/'.$order->number.'/batal')->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_daftar_pesanan_filter_cari_dan_ekspor(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->owner);

        $this->get('/admin/pesanan?status=paid')->assertSee($order->number);
        $this->get('/admin/pesanan?status=shipped')->assertDontSee($order->number);
        $this->get('/admin/pesanan?q=Budi')->assertSee($order->number);
        $csv = $this->get('/admin/pesanan/ekspor')->assertOk()->streamedContent();
        $this->assertStringContainsString($order->number, $csv);
    }

    public function test_tambah_dan_ubah_produk(): void
    {
        $this->actingAs($this->owner);
        $cat = Category::where('slug', 'kartu')->first();

        $this->post('/admin/produk', ['name' => 'Kartu Nama Uji', 'category_id' => $cat->id, 'price' => 50000])->assertSessionHasErrors('image');

        $this->put('/admin/produk/kartu-nama', [
            'name' => 'Kartu Nama Premium', 'slug' => 'kartu-nama', 'category_id' => $cat->id, 'price' => 47000,
            'is_active' => '1', 'meta_title' => 'Cetak Kartu Nama Premium Murah — CetakPro', 'focus_keyword' => 'kartu nama premium',
        ])->assertRedirect();

        $p = Product::where('slug', 'kartu-nama')->first();
        $this->assertSame(47000, $p->price);
        $this->assertSame('kartu nama premium', $p->focus_keyword);

        $this->post('/admin/produk/kartu-nama/aktif');
        $this->assertFalse($p->fresh()->is_active);
        $this->get('/produk/kartu-nama')->assertNotFound();
    }

    public function test_ubah_kategori_mengubah_opsi_harga(): void
    {
        $this->actingAs($this->owner);

        $this->put('/admin/kategori/kartu', [
            'name' => 'Kartu Nama', 'weight' => 250, 'production_days' => '2 hari kerja',
            'materials' => "Art Carton 260\nIvory 310", 'finishes' => "Tanpa laminasi\nDoff",
            'quantities' => "1 box (100) | 1\n2 box (200) | 1,8",
        ])->assertRedirect();

        $cat = Category::where('slug', 'kartu')->first();
        $this->assertSame(['Art Carton 260', 'Ivory 310'], $cat->materials());
        $this->assertSame(1.8, $cat->quantities()[1]['multiplier']);
        $this->assertSame(250, $cat->options['weight']);

        $this->put('/admin/kategori/kartu', ['name' => 'X', 'weight' => 1, 'production_days' => '1', 'materials' => 'a', 'finishes' => 'b', 'quantities' => 'x | 0'])
            ->assertSessionHasErrors('quantities');
    }

    public function test_menu_tambah_urut_hapus(): void
    {
        $this->actingAs($this->owner);

        $this->post('/admin/menu', ['label' => 'Promo', 'type' => 'url', 'url' => '/produk?promo=1', 'is_active' => '1']);
        $promo = MenuItem::where('label', 'Promo')->first();
        $this->assertNotNull($promo);

        $this->post('/admin/menu/'.$promo->id.'/naik');
        $last = MenuItem::where('location', 'header')->orderByDesc('sort_order')->first();
        $this->assertNotSame($promo->id, $last->id);

        $this->get('/')->assertSee('Promo');
        $this->delete('/admin/menu/'.$promo->id);
        $this->assertNull(MenuItem::find($promo->id));
    }

    public function test_promo_baru_dipakai_checkout_dan_bisa_dimatikan(): void
    {
        $this->actingAs($this->owner);
        $this->post('/admin/promo', ['code' => 'hemat20', 'percent' => 20])->assertRedirect();
        $this->post('/admin/promo', ['code' => 'HEMAT20', 'percent' => 5])->assertSessionHasErrors('code');

        $promo = Promo::where('code', 'HEMAT20')->first();
        $this->assertSame(20, \App\Services\OrderService::promoPercent('hemat20'));
        $this->post('/admin/promo/'.$promo->id.'/aktif');
        $this->assertNull(\App\Services\OrderService::promoPercent('HEMAT20'));

        Promo::create(['code' => 'MIN100', 'percent' => 10, 'min_subtotal' => 100000]);
        $this->assertNull(\App\Services\OrderService::promoPercent('MIN100', 45000));
        $this->assertSame(10, \App\Services\OrderService::promoPercent('MIN100', 150000));
    }

    public function test_pengaturan_mengubah_biaya_layanan(): void
    {
        $this->actingAs($this->owner)->put('/admin/pengaturan', [
            'shop_name' => 'CetakPro Bandung', 'service_fee' => 3000, 'payment_expiry_hours' => 12, 'couriers' => ['jne', 'tiki'],
        ])->assertRedirect();

        \App\Providers\AppServiceProvider::applySettings();
        $this->assertSame(3000, config('shop.service_fee'));
        $this->assertSame('jne,tiki', config('shop.rajaongkir.couriers'));
    }

    public function test_tampilan_tersimpan_di_akun(): void
    {
        $this->actingAs($this->owner)->postJson('/admin/tampilan', ['theme' => 'dark'])->assertOk();
        $this->assertSame('dark', $this->owner->fresh()->theme);
        $this->get('/admin')->assertSee('data-theme="dark"', false);
        $this->postJson('/admin/tampilan', ['theme' => 'ungu'])->assertStatus(422);
    }
}

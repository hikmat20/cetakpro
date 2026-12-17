<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_beranda_menampilkan_kategori_flash_deal_dan_menu(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belanja per kategori')
            ->assertSee('Flash Deal')
            ->assertSee('Produk terlaris')
            ->assertSee('Kartu &amp; Brosur', false)
            ->assertSee('Lacak Pesanan');
    }

    public function test_menu_navbar_mengikuti_tabel_menu_items(): void
    {
        \App\Models\MenuItem::where('label', 'Apparel')->update(['label' => 'Kaos & Merch']);

        $this->get('/')->assertSee('Kaos &amp; Merch', false)->assertDontSee('>Apparel<', false);
    }

    public function test_daftar_produk_memuat_20_item_per_halaman(): void
    {
        $response = $this->get('/produk')->assertOk();

        $this->assertSame(20, substr_count($response->getContent(), '<article class="pc fadein"'));
        $response->assertSee('data-next=', false);
    }

    public function test_infinite_load_mengembalikan_json_dan_halaman_terakhir_tanpa_next(): void
    {
        $this->getJson('/produk?partial=1&page=2')
            ->assertOk()
            ->assertJsonStructure(['html', 'next'])
            ->assertJsonPath('next', fn ($next) => str_contains($next, 'page=3'));

        $last = $this->getJson('/produk?partial=1&page=3')->assertOk();
        $this->assertNull($last->json('next'));
        $this->assertSame(8, substr_count($last->json('html'), '<article class="pc fadein"'));
    }

    public function test_filter_kategori_dan_pencarian(): void
    {
        $kategori = $this->get('/produk?kategori=kemasan')->assertOk();
        $kategori->assertSee('Box Kemasan Custom');
        $kategori->assertDontSee('Kartu Nama Premium');

        $this->get('/produk?q=mug')->assertOk()->assertSee('Mug Custom Keramik')->assertDontSee('Kartu Nama Premium');
        $this->get('/produk?q=tidak-ada-produk-ini')->assertOk()->assertSee('Produk tidak ditemukan');
    }

    public function test_urutan_dan_rentang_harga(): void
    {
        $murah = $this->get('/produk?urut=murah&min=0&max=30000')->assertOk();
        $murah->assertSee('Stiker Label Produk');
        $murah->assertDontSee('Roll-up Banner 60×160 cm');
    }

    public function test_detail_produk_dan_rekomendasi(): void
    {
        $this->get('/produk/kartu-nama')
            ->assertOk()
            ->assertSee('Kartu Nama Premium')
            ->assertSee('Rekomendasi untuk Anda')
            ->assertSee('Tambah ke Keranjang');

        $this->getJson('/produk/kartu-nama/rekomendasi?partial=1&page=2')
            ->assertOk()
            ->assertJsonStructure(['html', 'next']);
    }

    public function test_produk_nonaktif_tidak_bisa_dibuka(): void
    {
        Product::where('slug', 'kartu-nama')->update(['is_active' => false]);

        $this->get('/produk/kartu-nama')->assertNotFound();
        $this->get('/produk')->assertDontSee('/produk/kartu-nama"', false);
    }

    public function test_rumus_harga_mengikuti_mockup(): void
    {
        $kartu = Product::where('slug', 'kartu-nama')->with('category')->first();

        $this->assertSame(45000, $kartu->priceFor(0, 0, 0));
        // (45.000 + 25% + 12%) × 1,8 = 110.970 → dibulatkan ke Rp 500
        $this->assertSame(111000, $kartu->priceFor(1, 1, 1));
        $this->assertTrue($kartu->hasOptions(2, 2, 3));
        $this->assertFalse($kartu->hasOptions(3, 0, 0));
    }
}

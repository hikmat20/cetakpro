<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Support\Seo;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    private function check(array $page, string $key): ?string
    {
        return collect($page['checks'])->firstWhere('key', $key)['status'] ?? null;
    }

    public function test_halaman_publik_punya_meta_canonical_og_dan_data_terstruktur(): void
    {
        Product::where('slug', 'kartu-nama')->update(['meta_title' => 'Cetak Kartu Nama Premium Murah di Bandung', 'meta_description' => 'Deskripsi uji']);

        $this->get('/produk/kartu-nama')->assertOk()
            ->assertSee('<title>Cetak Kartu Nama Premium Murah di Bandung</title>', false)
            ->assertSee('<meta name="description" content="Deskripsi uji">', false)
            ->assertSee('<link rel="canonical" href="'.url('/produk/kartu-nama').'">', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('content="index,follow"', false);

        $this->get('/keranjang')->assertSee('content="noindex,follow"', false);
        $this->get('/produk?q=stiker')->assertSee('content="noindex,follow"', false);
    }

    public function test_sitemap_dan_robots(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
            ->assertSee(url('/produk/kartu-nama'), false)
            ->assertSee(url('/produk?kategori=stiker'), false);

        Product::where('slug', 'kartu-nama')->update(['is_active' => false]);
        $this->get('/sitemap.xml')->assertDontSee(url('/produk/kartu-nama').'<', false);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.url('/sitemap.xml'));
    }

    public function test_checklist_judul_otomatis_dan_kata_kunci(): void
    {
        $p = Product::where('slug', 'kartu-nama')->first();
        $page = Seo::audited(Seo::page('product', $p));
        $this->assertSame('bad', $this->check($page, 'keyword'));
        $this->assertNotSame('ok', $this->check($page, 'title'));
        $before = $page['score'];

        $p->update([
            'focus_keyword' => 'kartu nama',
            'meta_title' => 'Cetak Kartu Nama Premium, Harga Mulai 45 Ribu',
            'meta_description' => 'Cetak kartu nama premium di CetakPro: art carton 260 gsm, laminasi doff atau glossy, cek file gratis, dan kirim ke seluruh Indonesia.',
            'description' => str_repeat('Kartu nama premium dicetak dengan tinta berkualitas di kertas tebal yang awet. ', 10),
        ]);
        $page = Seo::audited(Seo::page('product', $p->fresh('category')));

        $this->assertSame('ok', $this->check($page, 'title'));
        $this->assertSame('ok', $this->check($page, 'description'));
        $this->assertSame('ok', $this->check($page, 'keyword_title'));
        $this->assertSame('ok', $this->check($page, 'keyword_slug'));
        $this->assertSame('ok', $this->check($page, 'content'));
        $this->assertGreaterThan($before, $page['score']);
    }

    public function test_judul_ganda_ditandai(): void
    {
        Product::whereIn('slug', ['kartu-nama', 'brosur-lipat'])->update(['meta_title' => 'Judul Yang Sama Untuk Dua Halaman Berbeda']);

        $page = Seo::all()->first(fn ($p) => $p['type'] === 'product' && $p['slug'] === 'kartu-nama');
        $this->assertSame('bad', $this->check($page, 'unique_title'));
    }

    public function test_admin_mengubah_seo_beranda_dan_kategori(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'owner']));

        $this->get('/admin/seo')->assertOk()->assertSee('Pemeriksaan situs')->assertSee('Kartu Nama Premium');
        $this->put('/admin/seo/page/home', ['meta_title' => 'Percetakan Online Murah dan Cepat — CetakPro', 'focus_keyword' => 'percetakan online'])->assertRedirect();
        $this->put('/admin/seo/category/stiker', ['meta_description' => 'Cetak stiker vinyl, chromo, dan transparan.'])->assertRedirect();

        $this->get('/')->assertSee('<title>Percetakan Online Murah dan Cepat — CetakPro</title>', false);
        $this->get('/produk?kategori=stiker')->assertSee('Cetak stiker vinyl, chromo, dan transparan.');
        $this->get('/admin/seo/page/lain')->assertNotFound();
    }
}

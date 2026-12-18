<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FlashDeal;
use App\Models\HomeTile;
use App\Models\MenuItem;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data contoh yang sama dengan mockup. Hapus atau ganti dengan data asli
 * setelah panel admin tersedia.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->categories();
        $this->products($categories);
        $this->homeTiles($categories);
        $this->flashDeals();
        $this->menu($categories);
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $rows = [
            'kartu' => ['Kartu & Brosur', [
                'materials' => ['Art Carton 260 gsm', 'Ivory 310 gsm', 'Linen Texture 280 gsm'],
                'finishes' => ['Doff', 'Glossy', 'Spot UV'],
                'quantities' => [['100 lembar', 100, 1], ['200 lembar', 200, 1.8], ['500 lembar', 500, 4], ['1.000 lembar', 1000, 7]],
                'description' => 'Cetak digital full color dengan warna tajam dan potongan presisi. Pilih bahan dan finishing sesuai kesan yang ingin Anda berikan.',
                'note' => 'Gunakan file minimal 300 dpi dan beri ruang aman 3 mm dari tepi agar tidak terpotong.',
                'production_days' => '2–3 hari kerja',
            ]],
            'banner' => ['Banner & Poster', [
                'materials' => ['Flexi 280 gsm', 'Flexi 340 gsm', 'Luster'],
                'finishes' => ['Tanpa finishing', 'Mata ayam', 'Jahit tepi'],
                'quantities' => [['1 pcs', 1, 1], ['2 pcs', 2, 1.9], ['5 pcs', 5, 4.5], ['10 pcs', 10, 8.5]],
                'description' => 'Media promosi indoor maupun outdoor dengan cetak resolusi tinggi, tahan cuaca, dan siap pasang.',
                'note' => 'Kirim file dalam ukuran asli atau skala 1:10 dengan resolusi minimal 100 dpi.',
                'production_days' => '1–2 hari kerja',
            ]],
            'stiker' => ['Stiker & Label', [
                'materials' => ['Vinyl putih', 'Vinyl transparan', 'Chromo'],
                'finishes' => ['Tanpa laminasi', 'Laminasi doff', 'Laminasi glossy'],
                'quantities' => [['10 pcs', 10, 1], ['50 pcs', 50, 3.5], ['100 pcs', 100, 6], ['500 pcs', 500, 24]],
                'description' => 'Stiker tahan air dengan potongan mengikuti pola. Cocok untuk label produk, kemasan, dan branding.',
                'note' => 'Sertakan garis potong (cut line) pada layer terpisah bila memiliki bentuk khusus.',
                'production_days' => '1–2 hari kerja',
            ]],
            'apparel' => ['Apparel', [
                'materials' => ['Cotton Combed 30s', 'Cotton Combed 24s', 'Polyester dry-fit'],
                'finishes' => ['Cetak DTF', 'Sablon manual', 'Sublimasi'],
                'quantities' => [['1 pcs', 1, 1], ['6 pcs', 6, 5], ['12 pcs', 12, 9], ['24 pcs', 24, 17]],
                'description' => 'Kaos custom dengan cetak full color yang lembut di kulit dan tahan cuci.',
                'note' => 'Ukuran dan jumlah per size dapat dikonfirmasi setelah pesanan dibuat.',
                'production_days' => '3–4 hari kerja',
            ]],
            'merch' => ['Merchandise', [
                'materials' => ['Keramik putih 11 oz', 'Keramik magic', 'Tumbler stainless'],
                'finishes' => ['Cetak 1 sisi', 'Cetak wrap penuh', 'Plus gift box'],
                'quantities' => [['1 pcs', 1, 1], ['6 pcs', 6, 5], ['12 pcs', 12, 9], ['24 pcs', 24, 17]],
                'description' => 'Merchandise personal maupun korporat dengan cetak sublimasi yang awet dan aman dicuci.',
                'note' => 'Gunakan template area cetak agar desain tidak terpotong di sisi gagang.',
                'production_days' => '3–4 hari kerja',
            ]],
            'kemasan' => ['Kemasan', [
                'materials' => ['Duplex 300 gsm', 'Kraft 250 gsm', 'Ivory 310 gsm'],
                'finishes' => ['Tanpa laminasi', 'Laminasi doff', 'Hot print'],
                'quantities' => [['50 pcs', 50, 1], ['100 pcs', 100, 1.8], ['500 pcs', 500, 7.5], ['1.000 pcs', 1000, 14]],
                'description' => 'Kemasan custom dengan potongan presisi untuk produk makanan, fashion, dan kosmetik.',
                'note' => 'Unduh dieline dari kami, lalu letakkan desain di dalam area cetak.',
                'production_days' => '4–6 hari kerja',
            ]],
        ];

        $made = [];
        $order = 0;
        foreach ($rows as $slug => [$name, $options]) {
            $options['quantities'] = array_map(
                fn ($q) => ['label' => $q[0], 'amount' => $q[1], 'multiplier' => $q[2]],
                $options['quantities']
            );

            $made[$slug] = Category::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'options' => $options, 'sort_order' => ++$order, 'is_active' => true]
            );
        }

        return $made;
    }

    /** @param array<string, Category> $categories */
    private function products(array $categories): void
    {
        // slug, nama, kategori, harga mulai, spesifikasi, gambar, label, ukuran, terlaris
        $base = [
            ['kartu-nama', 'Kartu Nama Premium', 'kartu', 45000, 'Art carton 260 gsm · 100 lembar', 'p-kartu-nama.svg', 'Terlaris', '9 × 5,5 cm (bisa custom)', true],
            ['brosur-lipat', 'Brosur Lipat 3 A4', 'kartu', 120000, 'Art paper 150 gsm · 100 lembar', 'p-brosur.svg', 'Populer', 'A4 dilipat 3 (21 × 29,7 cm)', true],
            ['flyer-a5', 'Flyer A5 Full Color', 'kartu', 65000, 'Art paper 120 gsm · 100 lembar', 'p-brosur.svg', 'Baru', 'A5 (14,8 × 21 cm)', false],
            ['rollup-banner', 'Roll-up Banner 60×160 cm', 'banner', 185000, 'Bahan Luster · termasuk stand', 'p-banner.svg', 'Terlaris', '60 × 160 cm', true],
            ['spanduk-vinyl', 'Spanduk Vinyl Outdoor', 'banner', 85000, 'Flexi 280 gsm · per meter', 'p-banner.svg', 'Outdoor', 'Sesuai ukuran (per meter)', false],
            ['poster-a2', 'Poster Ukuran A2', 'banner', 55000, 'Photo paper doff · 42 × 59,4 cm', 'p-poster.svg', 'Populer', 'A2 (42 × 59,4 cm)', true],
            ['stiker-vinyl', 'Stiker Vinyl Cutting', 'stiker', 35000, 'Tahan air · potong sesuai pola', 'p-stiker.svg', 'Baru', 'Custom (sesuai pola potong)', true],
            ['stiker-label', 'Stiker Label Produk', 'stiker', 28000, 'Chromo · kiss-cut', 'p-stiker.svg', 'Populer', 'Custom (mulai 3 × 3 cm)', false],
            ['kaos-dtf', 'Kaos Sablon DTF', 'apparel', 79000, 'Cotton combed 30s · full color', 'p-kaos.svg', 'Terlaris', 'S – XXL (pilih saat konfirmasi)', true],
            ['mug-custom', 'Mug Custom Keramik', 'merch', 45000, 'Cetak sublimasi · 11 oz', 'p-mug.svg', 'Populer', '11 oz (± 8 × 9,5 cm)', true],
            ['box-kemasan', 'Box Kemasan Custom', 'kemasan', 85000, 'Duplex 300 gsm · die-cut', 'p-box.svg', 'Baru', 'Custom (sesuai dieline)', true],
            ['box-mailer', 'Box Mailer Kraft', 'kemasan', 65000, 'Kraft 250 gsm · self-lock', 'p-box.svg', 'Populer', '20 × 15 × 5 cm', false],
        ];

        // Varian contoh supaya daftar produk cukup panjang untuk menguji infinite load.
        $variants = [['Doff', 1.15, 'Premium'], ['Hemat', 0.85, 'Hemat'], ['Express', 1.3, 'Kilat']];

        $order = 0;
        foreach ($base as [$slug, $name, $cat, $price, $spec, $image, $tag, $size, $best]) {
            Product::updateOrCreate(['slug' => $slug], [
                'category_id' => $categories[$cat]->id, 'name' => $name, 'spec' => $spec,
                'size' => $size, 'price' => $price, 'tag' => $tag, 'image' => $image,
                'is_bestseller' => $best, 'is_active' => true, 'sort_order' => ++$order,
            ]);
        }

        foreach ($variants as [$suffix, $factor, $tag]) {
            foreach ($base as [$slug, $name, $cat, $price, $spec, $image, , $size]) {
                Product::updateOrCreate(['slug' => $slug.'-'.Str::slug($suffix)], [
                    'category_id' => $categories[$cat]->id, 'name' => $name.' '.$suffix, 'spec' => $spec,
                    'size' => $size, 'price' => (int) (round($price * $factor / 500) * 500), 'tag' => $tag,
                    'image' => $image, 'is_bestseller' => false, 'is_active' => true, 'sort_order' => ++$order,
                ]);
            }
        }
    }

    /** @param array<string, Category> $categories */
    private function homeTiles(array $categories): void
    {
        $tiles = [
            ['Kartu Nama', 'p-kartu-nama.svg', 'kartu', 45000],
            ['Banner & Roll-up', 'p-banner.svg', 'banner', 85000],
            ['Brosur & Flyer', 'p-brosur.svg', 'kartu', 65000],
            ['Stiker Vinyl', 'p-stiker.svg', 'stiker', 28000],
            ['Kaos Sablon DTF', 'p-kaos.svg', 'apparel', 79000],
            ['Mug Custom', 'p-mug.svg', 'merch', 45000],
            ['Box Kemasan', 'p-box.svg', 'kemasan', 65000],
            ['Poster Ukuran A2', 'p-poster.svg', 'banner', 55000],
        ];

        foreach ($tiles as $i => [$title, $image, $cat, $price]) {
            HomeTile::updateOrCreate(['title' => $title], [
                'category_id' => $categories[$cat]->id, 'image' => $image,
                'price_from' => $price, 'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }
    }

    private function flashDeals(): void
    {
        $deals = ['kartu-nama' => 20, 'rollup-banner' => 15, 'stiker-vinyl' => 25, 'kaos-dtf' => 10, 'mug-custom' => 30];

        $order = 0;
        foreach ($deals as $slug => $percent) {
            $product = Product::where('slug', $slug)->first();
            if ($product) {
                FlashDeal::updateOrCreate(['product_id' => $product->id], [
                    'discount_percent' => $percent, 'sort_order' => ++$order, 'is_active' => true,
                ]);
            }
        }
    }

    /** @param array<string, Category> $categories */
    private function menu(array $categories): void
    {
        $items = [
            ['Beranda', 'url', '/', 'home', null],
            ['Semua Produk', 'url', '/produk', 'grid', null],
            ['Kartu & Brosur', 'category', null, 'card', 'kartu'],
            ['Banner & Poster', 'category', null, 'monitor', 'banner'],
            ['Stiker & Label', 'category', null, 'tag', 'stiker'],
            ['Apparel', 'category', null, 'shirt', 'apparel'],
            ['Kemasan', 'category', null, 'box', 'kemasan'],
            ['Lacak Pesanan', 'url', '/lacak', 'truck', null],
        ];

        foreach ($items as $i => [$label, $type, $url, $icon, $cat]) {
            MenuItem::updateOrCreate(['label' => $label, 'location' => 'header'], [
                'type' => $type, 'url' => $url, 'icon' => $icon,
                'category_id' => $cat ? $categories[$cat]->id : null,
                'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }

        foreach ([['CETAKBARU', 10, 0, true], ['AKHIRTAHUN', 15, 200000, true]] as [$code, $percent, $min, $on]) {
            \App\Models\Promo::updateOrCreate(['code' => $code], ['percent' => $percent, 'min_subtotal' => $min, 'is_active' => $on]);
        }
    }
}

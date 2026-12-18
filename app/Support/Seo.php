<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\SeoPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Meta SEO halaman publik dan checklist-nya. Satu sumber untuk layout publik
 * (judul, deskripsi, canonical, Open Graph) dan untuk halaman SEO di admin.
 */
class Seo
{
    public const TITLE = [30, 60];

    public const DESC = [120, 160];

    /** Data SEO efektif satu halaman. "auto_*" true bila belum diisi manual dan memakai isian otomatis. */
    public static function page(string $type, Product|Category|SeoPage|\App\Models\Page|null $model = null, ?string $key = null): array
    {
        $shop = config('shop.name');

        return match ($type) {
            'product' => [
                'type' => 'product', 'id' => $model->id, 'name' => $model->name, 'group' => 'Produk',
                'url' => route('products.show', $model), 'slug' => $model->slug,
                'title' => $model->meta_title ?: $model->name.' — '.$shop, 'auto_title' => blank($model->meta_title),
                'description' => $model->meta_description ?: Str::limit(strip_tags((string) ($model->description ?: ($model->category->options['description'] ?? ''))), 155, ''),
                'auto_description' => blank($model->meta_description),
                'keyword' => (string) $model->focus_keyword, 'content' => (string) $model->description,
                'image' => $model->image, 'image_alt' => $model->image_alt ?: $model->name,
                'edit' => route('admin.products.edit', $model),
            ],
            'category' => [
                'type' => 'category', 'id' => $model->id, 'name' => $model->name, 'group' => 'Kategori',
                'url' => route('products.index', ['kategori' => $model->slug]), 'slug' => $model->slug,
                'title' => $model->meta_title ?: $model->name.' — '.$shop, 'auto_title' => blank($model->meta_title),
                'description' => $model->meta_description ?: (string) ($model->options['description'] ?? ''),
                'auto_description' => blank($model->meta_description),
                'keyword' => (string) $model->focus_keyword, 'content' => (string) ($model->options['description'] ?? ''),
                'image' => null, 'image_alt' => null,
                'edit' => route('admin.seo.edit', ['category', $model->slug]),
            ],
            'info' => [
                'type' => 'info', 'id' => $model->id, 'name' => $model->title, 'group' => 'Info',
                'url' => route('pages.show', $model), 'slug' => $model->slug,
                'title' => $model->meta_title ?: $model->title.' — '.$shop, 'auto_title' => blank($model->meta_title),
                'description' => $model->meta_description ?: Str::limit($model->plainText(), 155, ''),
                'auto_description' => blank($model->meta_description),
                'keyword' => (string) $model->focus_keyword, 'content' => $model->plainText(),
                'image' => null, 'image_alt' => null,
                'edit' => route('admin.pages.edit', $model),
            ],
            default => self::fixedPage($key, $model),
        };
    }

    private static function fixedPage(string $key, ?SeoPage $row): array
    {
        $shop = config('shop.name');
        $defaults = [
            'home' => [$shop.' — Digital Printing Online', 'Cetak kartu nama, banner, stiker, kaos, hingga kemasan secara online. Upload desain, bayar, dan lacak pesanan sampai tiba.', route('home'), ''],
            'products' => ['Semua Produk Cetak — '.$shop, 'Pilih produk cetak: kartu nama, brosur, stiker, banner, kaos, dan undangan. Harga langsung tampil sesuai bahan dan jumlah.', route('products.index'), 'produk'],
        ][$key];

        return [
            'type' => 'page', 'id' => $key, 'name' => SeoPage::PAGES[$key], 'group' => 'Halaman',
            'url' => $defaults[2], 'slug' => $defaults[3],
            'title' => $row?->meta_title ?: $defaults[0], 'auto_title' => blank($row?->meta_title),
            'description' => $row?->meta_description ?: $defaults[1], 'auto_description' => blank($row?->meta_description),
            'keyword' => (string) $row?->focus_keyword, 'content' => null, 'image' => null, 'image_alt' => null,
            'edit' => route('admin.seo.edit', ['page', $key]),
        ];
    }

    /** Semua halaman publik yang bisa diindeks, lengkap dengan checklist dan skor. */
    public static function all(): Collection
    {
        $rows = SeoPage::all()->keyBy('key');
        $pages = collect(array_keys(SeoPage::PAGES))->map(fn ($k) => self::page('page', $rows[$k] ?? null, $k))
            ->concat(\App\Models\Page::active()->get()->map(fn ($p) => self::page('info', $p)))
            ->concat(Category::active()->get()->map(fn ($c) => self::page('category', $c)))
            ->concat(Product::active()->with('category')->orderBy('category_id')->orderBy('sort_order')->get()->map(fn ($p) => self::page('product', $p)));

        $titles = $pages->countBy(fn ($p) => mb_strtolower(trim($p['title'])));
        $descs = $pages->countBy(fn ($p) => mb_strtolower(trim($p['description'])));

        return $pages->map(fn ($p) => self::withAudit($p, $titles, $descs));
    }

    /** Checklist satu halaman (dengan pemeriksaan keunikan terhadap halaman lain). */
    public static function audited(array $page): array
    {
        $all = self::all();
        $titles = $all->reject(fn ($p) => $p['type'] === $page['type'] && $p['id'] === $page['id'])
            ->push($page)->countBy(fn ($p) => mb_strtolower(trim($p['title'])));
        $descs = $all->reject(fn ($p) => $p['type'] === $page['type'] && $p['id'] === $page['id'])
            ->push($page)->countBy(fn ($p) => mb_strtolower(trim($p['description'])));

        return self::withAudit($page, $titles, $descs);
    }

    private static function withAudit(array $p, Collection $titles, Collection $descs): array
    {
        $checks = self::checks($p, $titles, $descs);
        $points = collect($checks)->sum(fn ($c) => ['ok' => 1, 'warn' => 0.5, 'bad' => 0][$c['status']]);
        $p['checks'] = $checks;
        $p['score'] = (int) round($points / max(1, count($checks)) * 100);
        $p['grade'] = $p['score'] >= 80 ? 'ok' : ($p['score'] >= 50 ? 'warn' : 'bad');

        return $p;
    }

    /** @return array<int, array{key:string,label:string,status:string,hint:string}> */
    public static function checks(array $p, ?Collection $titles = null, ?Collection $descs = null): array
    {
        $c = [];
        $add = function (string $key, string $label, string $status, string $hint = '') use (&$c) {
            $c[] = compact('key', 'label', 'status', 'hint');
        };

        $tl = mb_strlen(trim($p['title']));
        $status = $tl >= self::TITLE[0] && $tl <= self::TITLE[1] ? 'ok' : (($tl > 0 && $tl <= 70) ? 'warn' : 'bad');
        if ($p['auto_title'] && $status === 'ok') {
            $status = 'warn';
        }
        $add('title', 'Judul SEO '.self::TITLE[0].'–'.self::TITLE[1].' karakter', $status,
            $tl.' karakter'.($p['auto_title'] ? ', masih judul otomatis' : ''));

        $dl = mb_strlen(trim($p['description']));
        $status = $dl >= self::DESC[0] && $dl <= self::DESC[1] ? 'ok' : (($dl >= 70 && $dl <= 180) ? 'warn' : 'bad');
        if ($p['auto_description'] && $status === 'ok') {
            $status = 'warn';
        }
        $add('description', 'Meta deskripsi '.self::DESC[0].'–'.self::DESC[1].' karakter', $status,
            ($dl ? $dl.' karakter' : 'kosong').($p['auto_description'] && $dl ? ', masih otomatis' : ''));

        $kw = mb_strtolower(trim($p['keyword']));
        if ($kw === '') {
            $add('keyword', 'Kata kunci utama diisi', 'bad', 'Kata yang dicari calon pembeli, misalnya "cetak kartu nama"');
        } else {
            $add('keyword', 'Kata kunci utama diisi', 'ok', '"'.$p['keyword'].'"');
            $add('keyword_title', 'Kata kunci ada di judul', str_contains(mb_strtolower($p['title']), $kw) ? 'ok' : 'bad');
            $add('keyword_description', 'Kata kunci ada di deskripsi', str_contains(mb_strtolower($p['description']), $kw) ? 'ok' : 'warn');
            if ($p['slug'] !== '') {
                $words = array_filter(explode('-', Str::slug($kw)), fn ($w) => mb_strlen($w) > 2);
                $hit = $words && collect($words)->every(fn ($w) => str_contains($p['slug'], $w));
                $add('keyword_slug', 'Kata kunci ada di URL', $hit ? 'ok' : 'warn', '/'.$p['slug']);
            }
        }

        if ($p['slug'] !== '') {
            $clean = preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $p['slug']) && strlen($p['slug']) <= 60;
            $add('slug', 'URL pendek dan rapi', $clean ? 'ok' : 'warn', $clean ? '' : 'Huruf kecil, angka, tanda hubung, maksimal 60 karakter');
        }

        if ($titles) {
            $n = $titles[mb_strtolower(trim($p['title']))] ?? 1;
            $add('unique_title', 'Judul tidak sama dengan halaman lain', $n > 1 ? 'bad' : 'ok', $n > 1 ? 'Dipakai '.$n.' halaman' : '');
        }
        if ($descs && $dl) {
            $n = $descs[mb_strtolower(trim($p['description']))] ?? 1;
            $add('unique_description', 'Deskripsi tidak sama dengan halaman lain', $n > 1 ? 'warn' : 'ok', $n > 1 ? 'Dipakai '.$n.' halaman' : '');
        }

        if ($p['content'] !== null) {
            $words = str_word_count(strip_tags($p['content']), 0, 'ÀÁÂÃÄÅàáâãäåÈÉÊËèéêëÌÍÎÏìíîïÒÓÔÕÖòóôõöÙÚÛÜùúûü0123456789');
            $min = in_array($p['type'], ['product', 'info'], true) ? 80 : 30;
            $add('content', 'Isi deskripsi minimal '.$min.' kata', $words >= $min ? 'ok' : ($words >= $min / 2 ? 'warn' : 'bad'), $words.' kata');
        }

        if ($p['type'] === 'product') {
            $exists = $p['image'] && is_file(public_path('images/produk/'.$p['image']));
            $add('image', 'Gambar produk ada dan punya teks alt', $exists ? 'ok' : 'bad', $exists ? 'Alt: '.$p['image_alt'] : 'File gambar tidak ditemukan');
        }

        return $c;
    }

    /** Pemeriksaan tingkat situs. */
    public static function site(): array
    {
        $https = str_starts_with((string) config('app.url'), 'https://');

        return [
            ['label' => 'Sitemap XML aktif', 'status' => 'ok', 'hint' => url('/sitemap.xml')],
            ['label' => 'robots.txt menutup halaman privat (admin, keranjang, checkout, pesanan)', 'status' => 'ok', 'hint' => url('/robots.txt')],
            ['label' => 'Alamat situs memakai HTTPS', 'status' => $https ? 'ok' : 'warn', 'hint' => $https ? '' : 'Ubah APP_URL ke https:// di server'],
            ['label' => 'Mode debug mati', 'status' => config('app.debug') ? 'warn' : 'ok', 'hint' => config('app.debug') ? 'APP_DEBUG=false di server' : ''],
            ['label' => 'Tag canonical dan Open Graph di semua halaman publik', 'status' => 'ok', 'hint' => ''],
            ['label' => 'Data terstruktur Product (harga, gambar) di halaman produk', 'status' => 'ok', 'hint' => 'schema.org/Product'],
        ];
    }
}

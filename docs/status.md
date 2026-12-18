# Status proyek (untuk melanjutkan di sesi baru)

Terakhir diperbarui: 18 Desember 2026.

## Ringkasan

CetakPro: e-commerce digital printing, Laravel 13 (PHP 8.3), Blade + CSS/JS biasa (tanpa Vite), MySQL. Bahasa antarmuka Indonesia. Pemilik: Hikmat.

Baca dulu: `README.md` (fitur dan cara menjalankan), `docs/rencana-teknis.md` (keputusan teknis per fase), `docs/deploy.md` (server).

## Yang sudah dibangun

- Fase 1: katalog, detail produk dengan harga per bahan/finishing/jumlah, keranjang dengan pilih produk, menu navbar dari tabel `menu_items`.
- Fase 2: checkout satu halaman, akun dibuat otomatis, pesanan, pembayaran (gateway simulasi), kedaluwarsa otomatis.
- Xendit (Invoice + webhook `x-callback-token` + cek status) dan RajaOngkir Komerce (cari lokasi + tarif), dipilih lewat `.env`.
- Panel admin Blade `/admin` (pemilik/operator): dashboard, pesanan (desain, status, resi, batal, refund, CSV), penawaran, pelanggan, laporan, produk, kategori, menu, promo, halaman info, SEO, pengaturan, tampilan terang/gelap.
- SEO: meta per halaman, skor + checklist (server `App\Support\Seo` dan JS `public/js/admin-seo.js` harus sama), sitemap, robots, canonical, OG, JSON-LD.
- Pelanggan: unggah file revisi, resi, akun, lupa sandi, lacak tanpa login, minta penawaran.
- Mockup HTML: `design/mockup` (toko), `design/admin/index.html` (admin).

## PENTING: belum pernah dijalankan

Semua kode di atas ditulis tanpa `composer install` (packagist diblokir di workspace Claude), jadi **`php artisan test` belum pernah dijalankan**. Yang sudah dicek hanya `php -l`, `node --check`, dan keseimbangan direktif Blade. Langkah pertama sesi berikutnya:

```bash
composer install
cp .env.example .env && php artisan key:generate
# untuk tes cukup SQLite in-memory dari phpunit.xml
php artisan test
```

Perbaiki semua tes yang gagal sebelum menambah fitur.

## Yang masih terbuka

- Isi Syarat & Ketentuan dan Kebijakan Privasi yang sebenarnya (seeder `PageSeeder` masih template).
- Placeholder `[EMAIL TOKO]` dan `[ALAMAT TOKO]` di footer `resources/views/layouts/app.blade.php`.
- API key Xendit dan RajaOngkir belum ada; integrasi baru diuji dengan `Http::fake`.
- Tes mockup jsdom lama punya 3 ekspektasi usang (jumlah produk 12, sekarang 48).
- Gambar produk unggahan disimpan di `public/images/produk` (cukup untuk satu server).

## Cara kerja dengan Claude

- Repo: `hikmat20/cetakpro` (privat), branch `main`. Push setelah setiap bagian selesai.
- Pemilik mengembangkan juga di lokal: selalu `git pull` dulu sebelum mengubah apa pun.
- Pemilik memakai ponsel; jawaban singkat dalam bahasa Indonesia.

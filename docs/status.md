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
- File: seluruh `storage` di volume Docker `cetakpro_storage`; gambar produk unggahan admin di disk `public` (`storage/app/public/produk`) lewat `App\Support\ProductImage`, gambar contoh di `public/images/produk`. Batas upload 50 MB (`docker/php.ini`).
- Monitoring `/admin/monitoring`: tab Cloudflare (GraphQL Analytics + status tunnel) dan tab catatan sendiri (`page_views`, anonim) + kondisi server. Lihat README bagian Monitoring.
- Deploy: Docker (PHP 8.5) + Cloudflare Tunnel di server rumah, `docs/deploy-docker.md`. Produksi berjalan di `https://cetakpro.hikmat.web.id` (port host 8090).
- Mockup HTML: `design/mockup` (toko), `design/admin/index.html` (admin).

## Tes

19 Desember 2026: **101 tes lolos** (termasuk `MonitoringTest`). Sebelumnya 18 Desember: 84 tes. Alur keranjang → checkout tamu → bayar (simulasi) → pesanan, dan semua halaman admin, sudah dicoba di browser tanpa error. `composer.lock` ikut di repo.

Catatan cache: jangan simpan objek (mis. Carbon) di cache; `cache.serializable_classes` = false sehingga objek terbaca sebagai incomplete object. Simpan teks/angka.

Catatan Blade: jangan pakai `@php(...)` satu baris di file yang juga punya blok `@php ... @endphp` (Blade menggabungkannya), dan jangan pakai `@json()` dengan array bersarang; pakai `{!! json_encode(...) !!}`.

## Yang masih terbuka

- Isi Syarat & Ketentuan dan Kebijakan Privasi yang sebenarnya (seeder `PageSeeder` masih template).
- Placeholder `[EMAIL TOKO]` dan `[ALAMAT TOKO]` di footer `resources/views/layouts/app.blade.php`.
- API key Xendit dan RajaOngkir belum ada; integrasi baru diuji dengan `Http::fake`.
- Tes mockup jsdom lama punya 3 ekspektasi usang (jumlah produk 12, sekarang 48).
- Email produksi belum diatur (masih `MAIL_MAILER=log`); panduan Brevo di `docs/deploy-docker.md` bagian 10.

## Cara kerja dengan Claude

- Repo: `hikmat20/cetakpro` (privat), branch `main`. Push setelah setiap bagian selesai.
- Pemilik mengembangkan juga di lokal: selalu `git pull` dulu sebelum mengubah apa pun.
- Pemilik memakai ponsel; jawaban singkat dalam bahasa Indonesia.

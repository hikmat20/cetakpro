# CetakPro — E-Commerce Digital Printing

Toko online produk digital printing (kartu nama, banner, stiker, kaos, mug, kemasan, dll.) dengan checkout yang otomatis membuat akun agar pesanan bisa dilacak sampai tiba.

**Status: Fase 1 berjalan.** Katalog (beranda, daftar produk dengan infinite load, detail, rekomendasi) dan keranjang berbasis sesi sudah ada di Laravel. Checkout, akun, pembayaran, dan tracking masih memakai mockup (Fase 2 dan 3).

## Isi repo

| Lokasi | Keterangan |
|---|---|
| `app/`, `routes/`, `config/`, … | Aplikasi Laravel 13 (PHP 8.3+) |
| `design/mockup/` | Mockup HTML satu file + sumbernya (`template.html`, `assets/`, `build.py`) |
| `public/images/produk/` | Ilustrasi produk (SVG) untuk dipakai di Blade/Vue nanti |
| `docs/rencana-teknis.md` | Stack, alur akun otomatis, rancangan tabel, roadmap |
| `docs/deployment.md` | Panduan deploy ke server (Nginx + PHP-FPM + MySQL) |
| `deploy/` | `deploy.sh` dan contoh konfigurasi Nginx |

## Menjalankan di lokal

Butuh PHP 8.3+, Composer, dan Node 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
# buat database MySQL "cetakpro" lalu isi DB_* di .env
# (atau ganti DB_CONNECTION=sqlite untuk percobaan cepat)
php artisan migrate --seed
php artisan serve
```

Buka `http://localhost:8000`. `--seed` mengisi data contoh yang sama dengan mockup (kategori, 48 produk, menu, kartu beranda, flash deal). Tampilan memakai CSS dan JS biasa di `public/`, jadi `npm install` dan `npm run build` belum diperlukan.

Untuk menjalankan tes (memakai SQLite di memori):

```bash
php artisan test
```

### Halaman yang sudah ada

| URL | Keterangan |
|---|---|
| `/` | Beranda: hero, flash deal, kategori, produk terlaris |
| `/produk` | Daftar produk: filter kategori, cari, harga, urutan, infinite load |
| `/produk/{slug}` | Detail: pilihan bahan, finishing, jumlah, harga langsung, upload desain, rekomendasi |
| `/keranjang` | Keranjang: centang produk yang dibeli, hapus |
| `/checkout` | Sementara halaman "segera hadir" |
| `/masuk`, `/lacak` | Sementara diarahkan ke halaman yang sama di mockup |
| `/mockup` | Mockup statis lengkap |

Menu navbar dibaca dari tabel `menu_items`, kartu kategori beranda dari `home_tiles`, dan flash deal dari `flash_deals`, jadi semuanya bisa diatur dari panel admin nanti tanpa mengubah kode.

> Setelah `composer install` pertama, **commit `composer.lock`** (repo ini belum menyertakannya) agar versi paket di server sama persis dengan di lokal.

## Mockup

`design/mockup/cetakpro-mockup.html` adalah satu file mandiri, bisa dibuka langsung di browser tanpa server. Semua halaman (beranda, produk, detail, keranjang, checkout, pembayaran, tracking) ada di dalamnya.

Untuk mengubahnya, edit `design/mockup/template.html` atau SVG di `design/mockup/assets/`, lalu rakit ulang:

```bash
python3 design/mockup/build.py
```

Font: Poppins (Google Fonts). Warna utama biru `#1E4FD8` dengan aksen merah `#D92D2D`.

## Deploy

Ringkasnya: clone repo di server, `composer install --no-dev`, isi `.env`, `php artisan migrate --force`, arahkan root Nginx ke `public/`. Langkah lengkap ada di [docs/deployment.md](docs/deployment.md). Untuk deploy berikutnya cukup jalankan `./deploy/deploy.sh`.

## Roadmap singkat

1. **Fase 0** — mockup + kerangka Laravel (selesai)
2. **Fase 1** — katalog produk, pilihan bahan × finishing × jumlah, keranjang (sekarang; formulir minta penawaran belum dipindahkan)
3. **Fase 2** — checkout + akun otomatis, upload desain, payment gateway
4. **Fase 3** — tracking pesanan, notifikasi email/WhatsApp, ongkir dan resi
5. **Fase 4** — panel admin, laporan, optimasi performa dan SEO

Detail tiap fase ada di [docs/rencana-teknis.md](docs/rencana-teknis.md).

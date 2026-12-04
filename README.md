# CetakPro — E-Commerce Digital Printing

Toko online produk digital printing (kartu nama, banner, stiker, kaos, mug, kemasan, dll.) dengan checkout yang otomatis membuat akun agar pesanan bisa dilacak sampai tiba.

**Status: Fase 0.** Mockup interaktif sudah final, kerangka Laravel 13 sudah siap di-deploy. Halaman asli belum dibangun.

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
php artisan migrate
npm install && npm run build
php artisan serve
```

Buka `http://localhost:8000`. Selama Fase 0, halaman utama diarahkan ke `/mockup`.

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

1. **Fase 0** — mockup + kerangka Laravel (sekarang)
2. **Fase 1** — katalog produk, varian (bahan × finishing × jumlah), keranjang
3. **Fase 2** — checkout + akun otomatis, upload desain, payment gateway
4. **Fase 3** — tracking pesanan, notifikasi email/WhatsApp, ongkir dan resi
5. **Fase 4** — panel admin, laporan, optimasi performa dan SEO

Detail tiap fase ada di [docs/rencana-teknis.md](docs/rencana-teknis.md).

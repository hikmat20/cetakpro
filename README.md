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

### Pembayaran (Fase 2)

Gateway masih **simulasi**: tidak ada uang sungguhan yang bergerak. Pengaturan di `.env`:

| Variabel | Fungsi |
|---|---|
| `SIMULATE_PAYMENT` | `true` menampilkan tombol "Saya Sudah Bayar (uji coba)". Matikan di produksi (`false`). |
| `PAYMENT_WEBHOOK_SECRET` | Kunci HMAC-SHA256 untuk webhook. Kosong berarti webhook mati (503). |
| `PAYMENT_GATEWAY` | `simulated`. Midtrans atau Xendit nanti cukup menambah satu kelas yang mengimplementasi `App\Services\Payment\PaymentGateway`. |
| `QUEUE_CONNECTION` | Email konfirmasi pesanan masuk antrean. Jalankan `php artisan queue:work` (atau pakai `sync` saat uji lokal). |

Pesanan yang belum dibayar 24 jam otomatis menjadi kedaluwarsa lewat `php artisan orders:expire`, dijadwalkan tiap 5 menit. Di server tambahkan cron: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1`.

Kode promo contoh: `CETAKBARU` (10%). Daftar kurir, bank, provinsi/kota, dan biaya ada di `config/shop.php`.

### Xendit dan RajaOngkir

Keduanya dipilih lewat `.env`. Bawaannya tetap simulasi dan tarif tetap, jadi proyek jalan tanpa akun apa pun.

**Xendit** (Invoice, halaman bayar Xendit memuat VA, QRIS, e-wallet, dan kartu):
1. Ambil *Secret key* (mode Test dulu) di Dashboard Xendit, Settings, API Keys.
2. Di Settings, Webhooks, isi URL callback **Invoice paid** dan **Invoice expired** dengan `https://domain-anda/webhook/xendit`, dan aktifkan notifikasi invoice kedaluwarsa. Salin *Verification token*.
3. `.env`: `PAYMENT_GATEWAY=xendit`, `XENDIT_SECRET_KEY=...`, `XENDIT_CALLBACK_TOKEN=...`, `SIMULATE_PAYMENT=false`.
4. Webhook butuh URL publik. Saat uji di lokal pakai tunnel (misalnya `ngrok http 8000`), atau andalkan tombol **"Saya sudah bayar, cek status"** di halaman pembayaran, yang menanyakan status invoice langsung ke Xendit.

Xendit tidak menandatangani isi webhook. Pengirim diverifikasi lewat header `x-callback-token`, dan nominal yang dibayar dicocokkan dengan total pesanan sebelum pesanan dilunasi.

**RajaOngkir** (Komerce, `rajaongkir.komerce.id`):
1. Ambil API key di dashboard RajaOngkir/Komerce.
2. Cari ID lokasi toko Anda: `GET https://rajaongkir.komerce.id/api/v1/destination/domestic-destination?search=NAMA KECAMATAN` dengan header `key`. Pakai `id`-nya sebagai `RAJAONGKIR_ORIGIN`.
3. `.env`: `SHIPPING_PROVIDER=rajaongkir`, `RAJAONGKIR_API_KEY=...`, `RAJAONGKIR_ORIGIN=...`, `RAJAONGKIR_COURIERS=jne,sicepat,jnt`.
4. Di checkout, pelanggan mencari kecamatan atau kode pos, lalu daftar kurir dan tarif muncul. Harga selalu dihitung ulang di server.

Berat dihitung dari `shop.default_weight` (500 g per produk) atau `options.weight` pada kategori (gram). Atur per kategori agar ongkir lebih akurat.

### Panel admin (`/admin`)

Blade biasa, tanpa Filament. Setelah `php artisan migrate --seed` di lokal, masuk di `/masuk` dengan **admin@cetakpro.test** / **password** (akun ini hanya dibuat di luar production). Di server buat akun sendiri:

```bash
php artisan admin:create anda@toko.id --name="Nama Anda"            # pemilik
php artisan admin:create staf@toko.id --role=operator               # hanya dashboard dan pesanan
```

| Halaman | Isi |
|---|---|
| Dashboard | Omzet hari ini dan 7 hari, pesanan perlu diproses, produk terlaris |
| Pesanan | Filter status, cari, ekspor CSV. Detail: setujui atau minta revisi desain, unduh file, majukan status (produksi hanya setelah semua desain disetujui, dikirim wajib resi), batalkan. Pelanggan dapat email tiap status berubah. |
| Produk | Tambah, ubah, unggah gambar, tampil/sembunyi, skor SEO per produk |
| Kategori & Opsi | Bahan, finishing, jumlah + pengali harga, berat untuk ongkir, lama produksi |
| Menu Navbar | Urutan, label, tujuan, tampil/sembunyi (tabel `menu_items`) |
| Kode Promo | Persen, minimal belanja, tanggal akhir, aktif/nonaktif, jumlah dipakai |
| SEO | Skor dan checklist semua halaman publik (lihat di bawah) |
| Pengaturan | Nama toko, WhatsApp, biaya layanan, batas bayar, lokasi asal dan kurir RajaOngkir |

Tampilan Terang, Gelap, atau Otomatis disimpan per akun admin.

### Akun pelanggan dan halaman info

- `/akun`: ubah nama, email, WhatsApp, dan kata sandi. `/lupa-sandi`: tautan reset dikirim ke email (berlaku 60 menit).
- Di halaman pesanan, pelanggan mengunggah file revisi bila admin meminta revisi. Status desain kembali "menunggu pemeriksaan".
- Nomor resi tampil dengan tombol salin. Pesanan lunas yang dibatalkan ditandai **perlu refund**; admin mencatat refund setelah dana ditransfer.
- `/halaman/syarat-ketentuan`, `/halaman/kebijakan-privasi`, `/halaman/tentang`, diubah di **Admin → Halaman Info** (format Markdown sederhana). Isi awalnya **template**: sesuaikan dan periksakan ke ahli hukum sebelum toko dibuka.

### Penawaran, lacak pesanan, pelanggan, laporan

- **Minta penawaran**: tombol di halaman produk (membawa produk dan pilihan bahan/finishing) dan halaman `/penawaran`. Lampiran opsional, ada jebakan bot. Pemilik toko mendapat email; tindak lanjut di **Admin → Penawaran** (status, harga, catatan, balas via WhatsApp).
- **Lacak pesanan** `/lacak`: tanpa login, cukup nomor pesanan + email. Menampilkan tahap, riwayat, dan resi, tanpa alamat.
- **Admin → Pelanggan**: total belanja, jumlah pesanan, riwayat, permintaan penawaran. **Admin → Laporan** (khusus pemilik): omzet per periode, harian, produk, kategori, kurir, ekspor CSV. Dihitung dari tanggal bayar; pesanan batal tidak dihitung.

Panduan server (Nginx, Supervisor untuk antrean, cron, backup, checklist `.env` produksi): **[docs/deploy.md](docs/deploy.md)**.

### SEO

Setiap halaman publik yang diindeks (beranda, semua produk, tiap kategori, tiap produk aktif) dinilai 0–100 dari checklist:

- Judul SEO 30–60 karakter, meta deskripsi 120–160 karakter (judul atau deskripsi otomatis dinilai "perlu dicek")
- Kata kunci utama diisi, dan muncul di judul, deskripsi, dan URL
- URL pendek dan rapi
- Judul dan deskripsi tidak sama dengan halaman lain
- Isi deskripsi cukup panjang (produk minimal 80 kata, kategori 30 kata)
- Gambar produk ada dan punya teks alt

Skor 80 ke atas Baik, 50–79 Cukup, di bawahnya Perlu perbaikan. Di form produk dan halaman SEO, checklist dan pratinjau hasil Google berubah langsung saat mengetik. Pemeriksaan tingkat situs: sitemap, robots.txt, HTTPS, mode debug, canonical dan Open Graph, data terstruktur Product.

Yang dibuat otomatis: `/sitemap.xml` (halaman dan produk aktif), `/robots.txt` (menutup admin, keranjang, checkout, pembayaran, pesanan), tag canonical dan Open Graph di layout, `noindex` untuk halaman privat dan hasil pencarian, JSON-LD `Product` di halaman produk. Daftarkan `https://domain-anda/sitemap.xml` di Google Search Console setelah deploy.

### Halaman yang sudah ada

| URL | Keterangan |
|---|---|
| `/` | Beranda: hero, flash deal, kategori, produk terlaris |
| `/produk` | Daftar produk: filter kategori, cari, harga, urutan, infinite load |
| `/produk/{slug}` | Detail: pilihan bahan, finishing, jumlah, harga langsung, upload desain, rekomendasi |
| `/keranjang` | Keranjang: centang produk yang dibeli, hapus |
| `/checkout` | Satu halaman: produk terpilih, pengiriman, metode bayar, data pembeli (akun dibuat otomatis), ringkasan biaya, kode promo |
| `/pembayaran/{no}` | Instruksi bayar (VA, QRIS, e-wallet, kartu), hitung mundur 24 jam |
| `/pesanan`, `/pesanan/{no}` | Daftar dan detail pesanan milik akun yang masuk |
| `/masuk`, `/keluar` | Login dan logout |
| `/lacak` | Ke `/pesanan` bila sudah masuk, selain itu ke `/masuk` |
| `POST /webhook/pembayaran` | Callback gateway, ditandatangani HMAC (`X-Signature`) |
| `/mockup` | Mockup statis lengkap |

Menu navbar dibaca dari tabel `menu_items`, kartu kategori beranda dari `home_tiles`, dan flash deal dari `flash_deals`, jadi semuanya bisa diatur dari panel admin nanti tanpa mengubah kode.

> Setelah `composer install` pertama, **commit `composer.lock`** (repo ini belum menyertakannya) agar versi paket di server sama persis dengan di lokal.

## Monitoring (panel admin)

Menu **Monitoring** (`/admin/monitoring`, khusus pemilik) punya ringkasan kondisi di atas dan dua tab:

- **Cloudflare**: request, kunjungan, bandwidth, persentase cache, error 4xx/5xx, grafik per jam/hari, halaman, negara, status respons, dan status tunnel. Sumbernya Cloudflare GraphQL Analytics (dataset adaptif, 30 hari di semua paket) dan REST API tunnel, disaring ke hostname toko (`APP_URL`). Hasil di-cache 10 menit; tombol **Muat ulang data** mengosongkan cache.
- **Catatan sendiri & server**: kunjungan yang direkam aplikasi (`App\Http\Middleware\RecordPageView`, tabel `page_views`): tampilan, pengunjung unik per hari, konversi ke pesanan, waktu proses, halaman terpopuler, paling lambat, 404, sumber, kampanye `utm_source`, perangkat, negara. Di bawahnya tabel kondisi server: database, antrean, tugas gagal, scheduler, disk, memori, beban CPU, lama menyala, ukuran unggahan, error terakhir di log, konfigurasi aplikasi, dan mode pembayaran.

Privasi: IP dan user agent **tidak disimpan**. Kolom `visitor` adalah hash yang berganti tiap hari (tanggal + IP + user agent + `APP_KEY`), jadi orang tidak bisa dilacak dari hari ke hari. Kunjungan admin, bot, AJAX, prefetch, checkout, dan webhook tidak dicatat. Data lebih dari `TRAFFIC_RETENTION_DAYS` (default 90) dihapus tiap malam oleh `traffic:prune`. Matikan pencatatan dengan `TRAFFIC_TRACKING=false`.

Mengaktifkan tab Cloudflare: buat API token (My Profile → API Tokens → Custom token) dengan izin **Zone · Analytics · Read** (zone toko) dan **Account · Cloudflare Tunnel · Read**, lalu isi:

```dotenv
CLOUDFLARE_API_TOKEN=...
CLOUDFLARE_ZONE_ID=...      # Overview domain, kolom kanan
CLOUDFLARE_ACCOUNT_ID=...   # Overview domain, kolom kanan
CLOUDFLARE_TUNNEL_ID=...    # halaman tunnel
```

Scheduler menulis detak tiap menit ke cache (`monitor:scheduler`); bila lebih dari 3 menit tidak ada detak, Monitoring menandainya **Masalah**.

## Mockup

Mockup panel admin (Blade nanti): `design/admin/index.html`, satu file HTML, buka langsung di browser.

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
2. **Fase 1** — katalog produk, pilihan bahan × finishing × jumlah, keranjang (selesai; formulir minta penawaran belum dipindahkan)
3. **Fase 2** — checkout + akun otomatis, pembayaran (gateway simulasi), daftar pesanan (sekarang; Midtrans/Xendit dan ongkir sungguhan belum dipilih)
4. **Panel admin + SEO** — Blade di `/admin` (sekarang)
5. **Fase 3** — tracking pesanan, notifikasi email/WhatsApp, ongkir dan resi
6. **Fase 4** — laporan, optimasi performa dan SEO

Detail tiap fase ada di [docs/rencana-teknis.md](docs/rencana-teknis.md).

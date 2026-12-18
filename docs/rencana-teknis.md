# Rencana Teknis

Dokumen ini merangkum arah teknis. Bagian yang bertanda **(pilihan)** belum final dan bisa diputuskan saat fase terkait dimulai.

## Stack

| Lapisan | Pilihan |
|---|---|
| Bahasa & framework | PHP 8.3+, Laravel 13 |
| Frontend | Tailwind CSS + Vite. Antarmuka: Blade + Livewire + Alpine.js **atau** Inertia.js + Vue 3 **(pilihan)** |
| Database | MySQL 8 (atau MariaDB) |
| Cache, sesi, antrean | Database dulu, pindah ke Redis saat trafik naik |
| Pencarian | Pencarian MySQL dulu; Meilisearch bila katalog besar **(pilihan)** |
| Panel admin | Blade biasa (layout dan CSS sama dengan toko), di `/admin` |
| File desain | Disk `local` dulu, lalu S3 / Cloudflare R2 |
| Pembayaran | Midtrans atau Xendit (VA, QRIS, e-wallet, kartu) **(pilihan)** |
| Ongkir & resi | RajaOngkir atau Biteship **(pilihan)** |
| Notifikasi | Email (SMTP/SES) dan WhatsApp (Fonnte, Wablas, atau Cloud API) **(pilihan)** |
| Server | Ubuntu, Nginx, PHP-FPM; deploy dengan `deploy/deploy.sh` atau Forge/Ploi |
| Pemantauan | Sentry untuk error, GitHub Actions untuk CI |

Catatan SEO: halaman publik (beranda, daftar, detail produk) sebaiknya dirender di server (Blade atau SSR). Area akun, checkout, dan tracking aman sebagai SPA.

## Keranjang dan urutan checkout

**Keranjang.** Setiap produk punya kotak centang. Pengguna memilih produk yang mau dibeli sekarang; sisanya tetap tersimpan. Ada "Pilih semua" dan "Hapus yang dipilih". Ringkasan di keranjang hanya menghitung produk yang dicentang dan tombol Checkout nonaktif bila tidak ada yang dipilih. Di database ini berupa kolom `cart_items.is_selected` (boolean, bawaan `true`).

**Checkout (satu halaman).** Urutan bagiannya:

1. Produk yang dibeli (hanya yang dipilih; ada tautan "Ubah pilihan di keranjang")
2. Pengiriman (alamat penerima dan kurir)
3. Metode pembayaran
4. Data pembeli dan akun
5. Ringkasan biaya di bagian bawah: subtotal, diskon, ongkos kirim, biaya layanan, total, lalu tombol "Buat Akun & Bayar Sekarang"

Setelah pesanan dibuat, hanya item yang dipilih yang dipindah ke `order_items`; item lain tetap di keranjang. Tombol "Beli Sekarang" di halaman produk memilih produk itu saja dan langsung membuka checkout.

## Alur akun otomatis saat checkout

1. Pengguna mengisi alamat dan data pembeli (nama, email, WhatsApp, kata sandi) di halaman checkout.
2. Saat "Buat Akun & Bayar" ditekan, server membuat `user` dan `order` dalam satu transaksi database.
3. Bila email sudah terdaftar, pengguna diminta masuk dulu, bukan membuat akun ganda.
4. Email verifikasi dan tautan lacak pesanan dikirim lewat antrean (queue).
5. Webhook payment gateway mengubah status pembayaran, lalu menulis satu baris ke `order_status_logs`.

## Menu navigasi

Menu di navbar dan footer diatur admin dari panel, bukan ditulis di kode, dan **terpisah dari kategori**. Kartu kategori di beranda dan filter di halaman produk membaca tabel `categories`; navbar membaca `menu_items`. Dengan begitu nama menu boleh berbeda dari nama kategori (misalnya "Promo" atau "Tentang Kami").

Kolom `menu_items`: `parent_id` (untuk submenu), `label`, `type` (`category`, `page`, `url`), `category_id` atau `url`, `location` (`header`, `footer`), `sort_order`, `is_active`, `open_in_new_tab`. Admin mengurutkan lewat halaman pengaturan menu di panel admin Blade. Hasil menu di-cache dan cache dihapus saat admin menyimpan.

## Yang sudah dibangun (Fase 1)

- Tabel `categories` menyimpan pilihan bahan, finishing, jumlah, deskripsi, dan estimasi produksi dalam satu kolom JSON `options`. Semua produk di kategori itu memakai pilihan yang sama. Rumus harga ada di `Product::priceFor()` dan sama dengan mockup: harga dasar ditambah persentase bahan dan finishing, dikali pengali jumlah, dibulatkan ke Rp 500.
- Pada rancangan awal ada tabel `product_variants`. Untuk Fase 1 diganti rumus di atas agar katalog bisa diisi cepat. Bila nanti harga tiap kombinasi perlu diatur manual, tabel varian ditambahkan tanpa mengubah antarmuka.
- Keranjang disimpan di sesi (`App\Support\Cart`) dan harga dihitung ulang dari database di setiap tampilan. Tabel `carts` dan `cart_items` baru dibuat di Fase 2 saat ada akun.
- File desain dari halaman produk disimpan di `storage/app/private/designs`.
- Tabel tambahan: `home_tiles` (kartu kategori beranda), `flash_deals`, dan `menu_items`.

## Rancangan tabel (awal)

- `users`: akun pelanggan dan admin (peran lewat kolom atau paket permission)
- `categories`, `products`
- `menu_items`: menu navigasi yang diatur admin, terpisah dari kategori (lihat bagian Menu navigasi)
- `product_variants`: kombinasi bahan × finishing × jumlah beserta harganya
- `carts`, `cart_items` (termasuk `is_selected`)
- `orders`: nomor pesanan, total, alamat pengiriman, kurir, metode bayar
- `order_items`: salinan nama dan harga saat dipesan, `design_file_path`, catatan
- `payments`: referensi gateway, status, waktu kedaluwarsa
- `shipments`: kurir, nomor resi, estimasi tiba
- `order_status_logs`: sumber riwayat di halaman tracking

Alur status pesanan mengikuti mockup: menunggu bayar → dibayar → desain disetujui → dicetak → dikirim → diterima.

## Roadmap

**Fase 1 — Katalog.** Migrasi dan seeder produk, halaman beranda, daftar (filter, urut, cari), detail dengan harga dinamis dan rekomendasi, keranjang dengan pilihan produk. Ganti route pratinjau `/mockup` di `routes/web.php`.

**Fase 2 — Checkout dan pembayaran.** Form checkout dengan validasi (pesan dalam bahasa Indonesia), pembuatan akun otomatis, upload dan validasi file desain (PDF, AI, PSD, JPG, maksimal 50 MB), integrasi payment gateway dan webhook, kedaluwarsa pembayaran 24 jam lewat scheduler.

**Fase 3 — Pesanan dan pengiriman.** Halaman tracking dan riwayat pesanan, perhitungan ongkir, input resi, notifikasi email dan WhatsApp, invoice PDF.

**Fase 4 — Admin dan penguatan.** Panel admin Blade (produk, pesanan, status produksi, persetujuan desain), laporan, cache dan indeks database, backup otomatis, pemantauan error.

## Keputusan yang masih terbuka

- Blade + Livewire atau Inertia + Vue untuk antarmuka.
- Payment gateway (Midtrans atau Xendit) dan penyedia ongkir.
- Apakah tim desain perlu fitur "minta bantuan desain" sebagai produk jasa tersendiri.
- Pajak (PPN) dan format invoice.

## Fase 2: yang sudah dibangun

- **Checkout satu halaman** (`CheckoutController`): hanya produk yang dicentang di keranjang. Harga, ongkir, promo, dan total dihitung ulang di server (`OrderService::quote`), angka di browser hanya tampilan.
- **Akun otomatis**: tamu mengisi nama, email (unik), WhatsApp, dan kata sandi; akun dibuat dalam transaksi yang sama dengan pesanan, lalu langsung masuk. Email yang sudah terdaftar diminta masuk dulu.
- **Pesanan**: tabel `orders`, `order_items` (salinan nama, spesifikasi, harga saat dibeli), `payments`, `order_status_logs`. Nomor `CP-TTTT-NNNN`.
- **Pembayaran**: antarmuka `PaymentGateway`, adapter `SimulatedGateway`. `OrderService::markPaid` idempoten (aman bila webhook dikirim berulang). Webhook diverifikasi HMAC.
- **Kedaluwarsa**: `orders:expire` tiap 5 menit.
- **Belum**: Midtrans/Xendit sungguhan, ongkir dan resi sungguhan (RajaOngkir/Biteship), formulir minta penawaran, tracking produksi lanjutan (Fase 3). Upload file desain sudah tersimpan di keranjang; pemindahan file ke pesanan masih berupa nama file.

## Xendit dan RajaOngkir

- `PaymentGateway` punya `isHosted()`, `charge()`, dan `status()`. `XenditGateway` membuat Invoice (`external_id` = nomor pesanan), pelanggan membayar di halaman Xendit. Callback di `POST /webhook/xendit` diverifikasi `x-callback-token` (`hash_equals`) dan nominalnya dicocokkan. `markPaid` dan `expire` idempoten.
- Kegagalan Xendit saat checkout membatalkan seluruh transaksi (akun baru, pesanan, keranjang tidak berubah) dan pelanggan melihat pesan ramah.
- `ShippingProvider` (`StaticShipping`, `RajaOngkirShipping`). Mode live: pencarian destinasi di-cache 1 hari, tarif 10 menit, satu permintaan per kurir. Kurir tanpa tarif dilewati. Bila API mati, checkout menolak dengan pesan, bukan membuat pesanan dengan ongkir 0.
- Pesanan menyimpan `destination_id` dan `weight` untuk keperluan resi dan pengiriman nanti.
- Belum dicoba ke API sungguhan (butuh kunci). Yang diuji: perilaku dengan respons tiruan (`Http::fake`).
- Panel admin akan memakai Blade biasa, bukan Filament.

## Panel admin dan SEO

- Peran di `users.role`: `customer`, `owner`, `operator`. Middleware `admin` (owner/operator) dan `admin:owner`.
- Status produksi: `paid → design_check → production → packing → shipped → delivered` (`OrderService::advance`). `order_items.design_status` (`pending|approved|revision`). Email `OrderStatusChanged` lewat antrean.
- Promo pindah dari config ke tabel `promos`. Pengaturan toko di tabel `settings`, dibaca saat boot dan menimpa `config('shop.*')`, di-cache dan dihapus saat disimpan.
- SEO: kolom `meta_title`, `meta_description`, `focus_keyword` di `products` dan `categories`, `description` dan `image_alt` di `products`, tabel `seo_pages` untuk beranda dan semua produk. Aturan di `App\Support\Seo` (server) dan `public/js/admin-seo.js` (langsung di form); keduanya harus diubah bersamaan.
- Gambar produk yang diunggah disimpan di `public/images/produk`. Untuk server dengan beberapa instance, pindahkan ke disk `public`/S3 nanti.

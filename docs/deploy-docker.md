# Deploy CetakPro dengan Docker + Cloudflare Tunnel (server rumah)

Panduan ini untuk server rumah yang **tidak punya IP publik**. Aplikasi jalan di Docker (PHP 8.5), dan Cloudflare Tunnel meneruskan trafik dari domain ke aplikasi. Tidak ada port yang dibuka di router.

Aplikasi lama di `/var/www/html` (Apache) **tidak perlu diubah**. Apache tetap di port 80/443, CetakPro di `127.0.0.1:8080`.

## Gambaran

```
Internet → Cloudflare (DNS + HTTPS) → cloudflared (container, network host)
         → http://localhost:8080 → container app (Apache + PHP 8.5)
                                 → container db (MySQL 8.4)
```

Service di `docker-compose.yml`:

| Service     | Fungsi                                              |
|-------------|-----------------------------------------------------|
| `app`       | Web CetakPro (Apache + PHP 8.5), port `127.0.0.1:8080` |
| `queue`     | Worker antrean (`queue:work`)                       |
| `scheduler` | `schedule:work` (kedaluwarsa pesanan tiap 5 menit)  |
| `db`        | MySQL 8.4, data tersimpan di volume `dbdata`        |
| `tunnel`    | cloudflared, menghubungkan domain ke `localhost:8080` |

## 1. Pindahkan DNS domain ke Cloudflare

Tunnel mengharuskan DNS domain dikelola Cloudflare. Langkahnya:

1. Login ke dash.cloudflare.com → **Add a site** → masukkan domain → pilih paket **Free**.
2. Cloudflare akan mengimpor record DNS yang ada. **Periksa hasilnya**, terutama record **MX, TXT (SPF/DKIM), dan record lain untuk email**. Tambahkan manual yang tidak ikut terimpor.
3. Di registrar domain (tempat beli domain), ganti **nameserver** ke dua nameserver yang ditampilkan Cloudflare.
4. Tunggu sampai status site di Cloudflare berubah menjadi **Active** (bisa beberapa menit sampai beberapa jam).

> Catatan: mengganti nameserver memindahkan **seluruh** DNS domain, termasuk subdomain lain yang sudah dipakai. Pastikan semuanya sudah diimpor sebelum langkah 3.

## 2. Buat Tunnel dan ambil token

1. Di Cloudflare: **Zero Trust** → **Networks** → **Connectors** (atau **Tunnels**) → **Create a tunnel** → pilih **Cloudflared**.
2. Beri nama, misalnya `cetakpro-rumah`. Pada langkah instalasi, pilih **Docker** dan **salin token** (string panjang setelah `--token`). Simpan token ini, jangan dibagikan.
3. Di tab **Public Hostname**, tambahkan:
   - Subdomain: `shop` (atau sesuai keinginan)
   - Domain: domain kamu
   - Service type: **HTTP**
   - URL: **`localhost:8080`**

Karena konfigurasi ini diatur di dashboard, tidak perlu file config di server.

## 3. Siapkan server

Pastikan Docker dan plugin Compose sudah terpasang (`docker compose version`).

```bash
sudo mkdir -p /opt/cetakpro
sudo chown $USER:$USER /opt/cetakpro
cd /opt/cetakpro
git clone https://github.com/hikmat20/cetakpro.git .
```

Repo ini privat, jadi pastikan server punya akses (deploy key atau login `gh`).

## 4. Buat file `.env` produksi

```bash
cp .env.example .env
```

Isi nilai penting berikut (sisanya ikuti `docs/deploy.md`):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://shop.domainkamu.com
SESSION_SECURE_COOKIE=true

DB_DATABASE=cetakpro
DB_USERNAME=cetakpro
DB_PASSWORD=ganti-dengan-password-kuat
DB_ROOT_PASSWORD=ganti-dengan-password-root-kuat

TUNNEL_TOKEN=token-dari-langkah-2
```

`DB_HOST` dan `DB_PORT` **tidak perlu diisi**, karena `docker-compose.yml` sudah mengaturnya ke service `db`.

Buat `APP_KEY` (jalankan sekali, lalu tempel hasilnya ke `APP_KEY=` di `.env`):

```bash
docker run --rm php:8.5-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
```

## 5. Jalankan container

```bash
docker compose up -d --build
docker compose ps
```

Pastikan `app`, `db`, dan `tunnel` berstatus **running** (`db` akan **healthy** setelah beberapa detik).

## 6. Migrasi, data awal, dan admin

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=CatalogSeeder --force
docker compose exec app php artisan db:seed --class=PageSeeder --force
docker compose exec app php artisan admin:create email-kamu@domain.com --role=owner
```

`admin:create` akan meminta password. Seeder `DatabaseSeeder` tidak membuat akun admin default di produksi, jadi akun owner dibuat lewat perintah di atas.

Ingat, teks halaman S&K dan Kebijakan Privasi masih template dan perlu ditinjau sebelum publik.

## 7. Verifikasi

```bash
curl -I http://127.0.0.1:8080        # harus 200 atau 302
curl -I https://shop.domainkamu.com  # harus 200 setelah tunnel aktif
```

Buka `https://shop.domainkamu.com` dari HP dengan data seluler (bukan Wi-Fi rumah) untuk memastikan akses publik berjalan.

## 8. Batasi `/admin` (disarankan)

Jangan biarkan panel admin hanya dilindungi password. Gunakan **Cloudflare Access**:

1. Zero Trust → **Access** → **Applications** → **Add an application** → **Self-hosted**.
2. Application domain: `shop.domainkamu.com`, path: `admin*`.
3. Policy **Allow**: Include → **Emails** → email kamu (login lewat kode OTP ke email).

Cara ini lebih sederhana daripada aturan Nginx di Tailscale, karena tidak perlu mengubah Apache atau aturan firewall. Tailscale tetap bisa dipakai untuk SSH ke server.

## 9. Monitoring di panel admin

Halaman **Monitoring** di `/admin/monitoring` langsung mencatat kunjungan sendiri setelah `migrate`. Untuk tab Cloudflare:

1. Cloudflare → **My Profile → API Tokens → Create Token → Custom token**.
2. Izin: **Zone · Analytics · Read** (zone `hikmat.web.id`) dan **Account · Cloudflare Tunnel · Read**.
3. Tambahkan ke `.env`:
   ```dotenv
   CLOUDFLARE_API_TOKEN=token-baca-saja
   CLOUDFLARE_ZONE_ID=...     # Overview domain, kolom kanan bawah
   CLOUDFLARE_ACCOUNT_ID=...  # Overview domain, kolom kanan bawah
   CLOUDFLARE_TUNNEL_ID=...   # ID di halaman tunnel cetakpro-tunnel
   ```
4. `docker compose up -d --force-recreate app queue scheduler`

Angka Cloudflare otomatis disaring ke hostname di `APP_URL`, jadi subdomain lain di domain yang sama tidak ikut terhitung.

## Update aplikasi

```bash
cd /opt/cetakpro
git pull
docker compose up -d --build
docker compose exec app php artisan migrate --force
```

## Backup

```bash
# Database
docker compose exec db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" cetakpro' > backup-$(date +%F).sql

# File upload (volume uploads)
docker run --rm -v cetakpro_uploads:/data -v "$PWD":/backup alpine tar czf /backup/uploads-$(date +%F).tar.gz -C /data .
```

Simpan salinan backup di luar server rumah (mis. Google Drive atau disk lain), karena kalau server rusak, backup di server ikut hilang.

## Masalah umum

- **Error 502 dari Cloudflare**: container `app` belum jalan. Cek `docker compose ps` dan `docker compose logs app`.
- **Tunnel tidak terhubung**: cek `docker compose logs tunnel`, dan pastikan `TUNNEL_TOKEN` benar.
- **Link atau redirect masih `http://`**: pastikan `APP_URL` memakai `https://`. Proxy sudah dipercaya lewat `trustProxies` di `bootstrap/app.php`.
- **Listrik atau internet mati**: layanan akan kembali otomatis karena `restart: unless-stopped`, asalkan Docker ikut menyala saat boot (`sudo systemctl enable docker`).

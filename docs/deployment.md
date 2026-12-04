# Deploy ke Server

Panduan untuk satu server Ubuntu 22.04/24.04 dengan Nginx, PHP-FPM, dan MySQL. Ganti `example.com` dan path sesuai kebutuhan.

## 1. Prasyarat server

```bash
sudo apt update
sudo apt install -y nginx mysql-server git unzip curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd
# Composer: https://getcomposer.org/download/
# Node 20+ (untuk build Vite): https://nodejs.org atau nvm
```

Buat user khusus aplikasi (mis. `deploy`) agar tidak berjalan sebagai root.

## 2. Database

```sql
CREATE DATABASE cetakpro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cetakpro'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_SANDI_KUAT';
GRANT ALL PRIVILEGES ON cetakpro.* TO 'cetakpro'@'localhost';
FLUSH PRIVILEGES;
```

## 3. Ambil kode dan siapkan aplikasi

```bash
sudo mkdir -p /var/www/cetakpro && sudo chown deploy:deploy /var/www/cetakpro
git clone git@github.com:NAMA_AKUN/NAMA_REPO.git /var/www/cetakpro
cd /var/www/cetakpro

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
DB_PASSWORD=...        # sandi database dari langkah 2
```

Lalu:

```bash
php artisan migrate --force
php artisan storage:link
npm ci && npm run build

# hak tulis untuk PHP-FPM
sudo chown -R deploy:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache

php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 4. Nginx

```bash
sudo cp deploy/nginx.conf.example /etc/nginx/sites-available/cetakpro
sudo nano /etc/nginx/sites-available/cetakpro     # ganti server_name
sudo ln -s /etc/nginx/sites-available/cetakpro /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Document root harus `public/`, bukan akar proyek. Untuk upload desain, samakan `upload_max_filesize` dan `post_max_size` di `/etc/php/8.3/fpm/php.ini` dengan `client_max_body_size` (contoh: 64M), lalu `sudo systemctl restart php8.3-fpm`.

## 5. HTTPS

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d example.com -d www.example.com
```

## 6. Antrean dan scheduler

Cron untuk scheduler (`crontab -e` sebagai user `deploy`):

```
* * * * * cd /var/www/cetakpro && php artisan schedule:run >> /dev/null 2>&1
```

Worker antrean dengan systemd, `/etc/systemd/system/cetakpro-queue.service`:

```ini
[Unit]
Description=CetakPro queue worker
After=network.target

[Service]
User=deploy
Group=www-data
WorkingDirectory=/var/www/cetakpro
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable --now cetakpro-queue
```

Antrean baru terpakai mulai Fase 2 (email, webhook), tetapi aman diaktifkan dari sekarang.

## 7. Deploy berikutnya

```bash
cd /var/www/cetakpro && ./deploy/deploy.sh
```

Skrip menjalankan: mode maintenance, `git pull`, `composer install --no-dev`, build aset, migrasi, cache konfigurasi, dan memuat ulang worker.

## Memeriksa hasil

- `https://example.com/mockup` menampilkan mockup (halaman utama `/` diarahkan ke sini selama Fase 0).
- Kalau halaman putih atau error 500: lihat `storage/logs/laravel.log` dan `/var/log/nginx/error.log`; paling sering karena izin `storage/` atau `.env` belum diisi.

## Catatan keamanan

- Jangan commit `.env`. File itu sudah ada di `.gitignore`.
- Pastikan `APP_DEBUG=false` di produksi.
- Simpan kunci API payment gateway hanya di `.env` server.

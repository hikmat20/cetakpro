# Deploy CetakPro ke server

Panduan untuk VPS Ubuntu 24.04 dengan Nginx, PHP-FPM 8.3, dan MySQL 8. Ganti `cetakpro.id` dan `/var/www/cetakpro` sesuai server Anda.

## 1. Paket server

```bash
sudo apt update
sudo apt install -y nginx mysql-server git unzip supervisor \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-intl php8.3-gd php8.3-bcmath
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
```

Naikkan batas unggah agar file desain 50 MB bisa masuk. Di `/etc/php/8.3/fpm/php.ini`:

```ini
upload_max_filesize = 55M
post_max_size = 60M
memory_limit = 256M
```

## 2. Database

```sql
CREATE DATABASE cetakpro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cetakpro'@'localhost' IDENTIFIED BY 'GANTI-SANDI-KUAT';
GRANT ALL PRIVILEGES ON cetakpro.* TO 'cetakpro'@'localhost';
```

## 3. Kode

```bash
sudo mkdir -p /var/www/cetakpro && sudo chown $USER:www-data /var/www/cetakpro
git clone git@github.com:hikmat20/cetakpro.git /var/www/cetakpro
cd /var/www/cetakpro
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
```

## 4. `.env` produksi (wajib dicek)

| Variabel | Nilai |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://cetakpro.id` (pakai https) |
| `DB_*` | dari langkah 2 |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP sungguhan (misalnya Mailgun, Brevo, Zoho, atau SMTP hosting) |
| `QUEUE_CONNECTION` | `database` |
| `SIMULATE_PAYMENT` | `false` |
| `PAYMENT_GATEWAY` | `xendit`, dengan `XENDIT_SECRET_KEY` (live) dan `XENDIT_CALLBACK_TOKEN` |
| `SHIPPING_PROVIDER` | `rajaongkir`, dengan `RAJAONGKIR_API_KEY` dan `RAJAONGKIR_ORIGIN` |
| `SESSION_SECURE_COOKIE` | `true` |

Lalu:

```bash
php artisan migrate --force
php artisan db:seed --class=CatalogSeeder --force   # hanya pertama kali, katalog contoh
php artisan db:seed --class=PageSeeder --force      # S&K, Privasi, Tentang (template)
php artisan admin:create anda@cetakpro.id --name="Nama Anda"
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache public/images/produk
```

`DatabaseSeeder` tidak membuat akun `admin@cetakpro.test` saat `APP_ENV=production`.

## 5. Nginx

`/etc/nginx/sites-available/cetakpro`:

```nginx
server {
    listen 80;
    server_name cetakpro.id www.cetakpro.id;
    root /var/www/cetakpro/public;
    index index.php;
    client_max_body_size 60M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~* \.(css|js|svg|png|jpg|jpeg|webp|woff2)$ { expires 30d; access_log off; }
    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/cetakpro /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d cetakpro.id -d www.cetakpro.id
```

## 6. Antrean email (Supervisor)

Email konfirmasi, perubahan status, dan penawaran dikirim lewat antrean. `/etc/supervisor/conf.d/cetakpro-worker.conf`:

```ini
[program:cetakpro-worker]
command=php /var/www/cetakpro/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/cetakpro/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start cetakpro-worker
```

## 7. Scheduler (cron)

Membatalkan pesanan yang belum dibayar setelah batas waktu (`orders:expire`, tiap 5 menit). `sudo crontab -u www-data -e`:

```cron
* * * * * cd /var/www/cetakpro && php artisan schedule:run >> /dev/null 2>&1
```

## 8. Backup

Database tiap malam, simpan 14 hari. Simpan juga salinan di luar server (misalnya Google Drive atau S3 lewat `rclone`).

```cron
30 2 * * * mysqldump --single-transaction -u cetakpro -p'GANTI-SANDI-KUAT' cetakpro | gzip > /var/backups/cetakpro-$(date +\%F).sql.gz && find /var/backups -name 'cetakpro-*.sql.gz' -mtime +14 -delete
```

File yang juga perlu dicadangkan: `storage/app/private` (file desain dan lampiran penawaran) dan `public/images/produk` (gambar produk yang diunggah).

## 9. Setelah online

- Xendit: ganti ke kunci **live**, isi URL webhook `https://cetakpro.id/webhook/xendit` untuk Invoice paid dan expired.
- Google Search Console: daftarkan domain dan kirim `https://cetakpro.id/sitemap.xml`. Cek **Admin → SEO** untuk halaman yang skornya rendah.
- Ganti isi **Admin → Halaman Info** (S&K, Privasi, Tentang) dan **Admin → Pengaturan** (nama toko, WhatsApp, lokasi asal).
- Ganti placeholder `[EMAIL TOKO]` dan `[ALAMAT TOKO]` di footer (`resources/views/layouts/app.blade.php`).
- Coba satu pesanan sungguhan dari checkout sampai status Dikirim.

## Update kode berikutnya

```bash
cd /var/www/cetakpro
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```

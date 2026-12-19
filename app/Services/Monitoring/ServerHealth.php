<?php

namespace App\Services\Monitoring;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pemeriksaan kondisi server dan aplikasi. Di dalam Docker, angka memori,
 * beban CPU, dan uptime dibaca dari /proc sehingga mencerminkan mesin host.
 *
 * Setiap pemeriksaan: label, value, level (ok|warn|bad|info), note.
 */
class ServerHealth
{
    public function checks(): array
    {
        return array_values(array_filter([
            $this->database(),
            $this->queue(),
            $this->failedJobs(),
            $this->scheduler(),
            $this->disk(),
            $this->memory(),
            $this->load(),
            $this->uptime(),
            $this->uploads(),
            $this->lastError(),
            $this->app(),
            $this->payments(),
            $this->mail(),
        ]));
    }

    /** Ringkasan untuk kartu di atas halaman. */
    public function summary(array $checks): array
    {
        $by = collect($checks)->keyBy('key');
        $problems = collect($checks)->whereIn('level', ['warn', 'bad']);

        return [
            'level' => $problems->contains('level', 'bad') ? 'bad' : ($problems->isNotEmpty() ? 'warn' : 'ok'),
            'problems' => $problems->count(),
            'disk' => $by->get('disk'),
            'queue' => $by->get('queue'),
            'error' => $by->get('error'),
        ];
    }

    private function database(): array
    {
        try {
            $t = microtime(true);
            DB::select('select 1');
            $ms = (microtime(true) - $t) * 1000;
            $size = $this->databaseSize();

            return $this->row('db', 'Database', DB::connection()->getDriverName().' · '.number_format($ms, 1, ',', '.').' ms', $ms > 200 ? 'warn' : 'ok',
                $size !== null ? 'Ukuran data '.\App\Support\Format::bytes($size) : null);
        } catch (Throwable $e) {
            return $this->row('db', 'Database', 'Tidak terhubung', 'bad', mb_substr($e->getMessage(), 0, 160));
        }
    }

    private function databaseSize(): ?int
    {
        try {
            return match (DB::connection()->getDriverName()) {
                'mysql', 'mariadb' => (int) DB::selectOne('select sum(data_length + index_length) as s from information_schema.tables where table_schema = database()')->s,
                'sqlite' => is_file($db = (string) config('database.connections.sqlite.database')) ? filesize($db) : null,
                default => null,
            };
        } catch (Throwable) {
            return null;
        }
    }

    private function queue(): array
    {
        $driver = config('queue.default');
        if ($driver !== 'database' || ! Schema::hasTable('jobs')) {
            return $this->row('queue', 'Antrean', $driver, $driver === 'sync' ? 'info' : 'ok', $driver === 'sync' ? 'Tugas dijalankan langsung, tanpa worker.' : null);
        }
        $pending = DB::table('jobs')->count();
        $oldest = DB::table('jobs')->whereNull('reserved_at')->min('available_at');
        $age = $oldest ? now()->timestamp - (int) $oldest : 0;

        return $this->row('queue', 'Antrean', $pending.' menunggu', $age > 600 ? 'bad' : ($pending > 50 ? 'warn' : 'ok'),
            $age > 600 ? 'Tugas tertua menunggu '.\App\Support\Format::duration($age).'. Worker antrean kemungkinan mati.' : 'Diproses oleh container queue.', ['pending' => $pending]);
    }

    private function failedJobs(): ?array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return null;
        }
        $failed = DB::table('failed_jobs')->count();
        $last = DB::table('failed_jobs')->max('failed_at');

        return $this->row('failed', 'Tugas gagal', (string) $failed, $failed ? 'warn' : 'ok',
            $failed ? 'Terakhir '.CarbonImmutable::parse($last)->diffForHumans().'. Cek: php artisan queue:failed' : null);
    }

    private function scheduler(): array
    {
        $beat = Cache::get('monitor:scheduler');
        if (! $beat) {
            return $this->row('scheduler', 'Scheduler', 'Belum pernah terdeteksi', app()->environment('production') ? 'bad' : 'info',
                'Pastikan container scheduler berjalan (schedule:work).');
        }
        $age = now()->diffInSeconds(CarbonImmutable::parse($beat), true);

        return $this->row('scheduler', 'Scheduler', 'Terakhir '.CarbonImmutable::parse($beat)->diffForHumans(), $age > 180 ? 'bad' : 'ok',
            $age > 180 ? 'Kedaluwarsa pesanan otomatis tidak berjalan selama scheduler mati.' : null);
    }

    private function disk(): ?array
    {
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        if (! $free || ! $total) {
            return null;
        }
        $pct = $free / $total * 100;

        return $this->row('disk', 'Disk', \App\Support\Format::bytes($free).' bebas dari '.\App\Support\Format::bytes($total),
            $pct < 5 ? 'bad' : ($pct < 15 ? 'warn' : 'ok'), number_format($pct, 0).'% tersisa', ['pct' => round(100 - $pct)]);
    }

    private function memory(): ?array
    {
        $info = @file_get_contents('/proc/meminfo');
        if (! $info || ! preg_match('/MemTotal:\s+(\d+)/', $info, $t) || ! preg_match('/MemAvailable:\s+(\d+)/', $info, $a)) {
            return null;
        }
        $total = $t[1] * 1024;
        $avail = $a[1] * 1024;
        $pct = $avail / $total * 100;

        return $this->row('memory', 'Memori', \App\Support\Format::bytes($avail).' tersedia dari '.\App\Support\Format::bytes($total),
            $pct < 5 ? 'bad' : ($pct < 12 ? 'warn' : 'ok'), null, ['pct' => round(100 - $pct)]);
    }

    private function load(): ?array
    {
        $load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;
        if (! $load) {
            return null;
        }
        $cpus = max(1, (int) preg_match_all('/^processor/m', (string) @file_get_contents('/proc/cpuinfo')));
        $fmt = fn ($v) => number_format($v, 2, ',', '.');

        return $this->row('load', 'Beban CPU', $fmt($load[0]).' · '.$fmt($load[1]).' · '.$fmt($load[2]),
            $load[1] > $cpus * 1.5 ? 'bad' : ($load[1] > $cpus ? 'warn' : 'ok'), "Rata-rata 1, 5, 15 menit · {$cpus} inti CPU");
    }

    private function uptime(): ?array
    {
        $raw = @file_get_contents('/proc/uptime');
        if (! $raw) {
            return null;
        }
        $sec = (float) strtok($raw, ' ');

        return $this->row('uptime', 'Server menyala', \App\Support\Format::duration($sec), $sec < 600 ? 'warn' : 'info',
            $sec < 600 ? 'Server baru saja menyala ulang. Mungkin listrik atau internet sempat padam.' : null);
    }

    private function uploads(): array
    {
        $size = Cache::remember('monitor:uploads-size', 900, function () {
            $dir = storage_path('app');
            if (! is_dir($dir)) {
                return 0;
            }
            $bytes = 0;
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
                $bytes += $f->getSize();
            }

            return $bytes;
        });

        return $this->row('uploads', 'File unggahan', \App\Support\Format::bytes($size), 'info', 'Desain pelanggan dan gambar produk. Dihitung ulang tiap 15 menit.');
    }

    private function lastError(): array
    {
        $file = storage_path('logs/laravel.log');
        if (! is_file($file)) {
            return $this->row('error', 'Error terakhir', 'Tidak ada', 'ok');
        }
        $fh = fopen($file, 'r');
        $len = filesize($file);
        fseek($fh, max(0, $len - 262144));
        $tail = (string) stream_get_contents($fh);
        fclose($fh);

        if (! preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $tail, $m, PREG_SET_ORDER)) {
            return $this->row('error', 'Error terakhir', 'Tidak ada', 'ok', 'Log: '.\App\Support\Format::bytes($len));
        }
        $last = end($m);
        $at = CarbonImmutable::parse($last[1], config('app.timezone'));
        $today = collect($m)->filter(fn ($x) => str_starts_with($x[1], now()->toDateString()))->count();
        $message = mb_substr(preg_replace('/\s*\{.*$/s', '', $last[3]), 0, 180);

        return $this->row('error', 'Error terakhir', $at->diffForHumans(), $at->gt(now()->subHour()) ? 'bad' : ($today ? 'warn' : 'ok'),
            $message.($today > 1 ? " · {$today} error hari ini" : ''), ['at' => $at]);
    }

    private function app(): array
    {
        $prod = app()->environment('production');
        $issues = array_filter([
            $prod && config('app.debug') ? 'APP_DEBUG masih true' : null,
            $prod && ! str_starts_with((string) config('app.url'), 'https://') ? 'APP_URL belum https' : null,
        ]);

        return $this->row('app', 'Aplikasi', 'PHP '.PHP_VERSION.' · Laravel '.app()->version().' · '.app()->environment(),
            $issues ? 'bad' : 'ok', $issues ? implode(', ', $issues) : null);
    }

    private function payments(): array
    {
        $gateway = config('shop.gateway');
        $shipping = config('shop.shipping');

        return $this->row('payments', 'Pembayaran & ongkir', "{$gateway} · {$shipping}",
            $gateway === 'simulated' && app()->environment('production') ? 'warn' : 'info',
            $gateway === 'simulated' ? 'Pembayaran masih simulasi. Belum bisa menerima uang sungguhan.' : null);
    }

    private function mail(): array
    {
        $mailer = config('mail.default');
        $from = (string) config('mail.from.address');
        $prod = app()->environment('production');
        $note = match (true) {
            $mailer === 'log' => 'Email hanya ditulis ke log, belum terkirim ke pelanggan. Atur MAIL_* (mis. Brevo SMTP), lalu uji: php artisan mail:test email@anda.com',
            str_ends_with($from, '@example.com') => 'MAIL_FROM_ADDRESS masih contoh. Gunakan alamat di domain toko.',
            default => 'Dari '.$from,
        };
        $bad = $mailer === 'log' || str_ends_with($from, '@example.com');

        return $this->row('mail', 'Email', $mailer.($mailer === 'smtp' ? ' · '.config('mail.mailers.smtp.host') : ''), $bad ? ($prod ? 'warn' : 'info') : 'ok', $note);
    }

    private function row(string $key, string $label, string $value, string $level, ?string $note = null, array $extra = []): array
    {
        return compact('key', 'label', 'value', 'level', 'note') + $extra;
    }
}

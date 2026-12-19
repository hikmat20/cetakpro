<?php

namespace App\Console\Commands;

use App\Models\PageView;
use Illuminate\Console\Command;

class PruneTraffic extends Command
{
    protected $signature = 'traffic:prune';

    protected $description = 'Hapus catatan kunjungan yang lebih tua dari batas simpan (TRAFFIC_RETENTION_DAYS)';

    public function handle(): int
    {
        $days = max(7, (int) config('shop.traffic.retention_days'));
        $deleted = PageView::where('day', '<', now()->subDays($days)->toDateString())->delete();
        $this->info("{$deleted} catatan kunjungan lebih dari {$days} hari dihapus.");

        return self::SUCCESS;
    }
}

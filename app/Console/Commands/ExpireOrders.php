<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Tandai pesanan yang belum dibayar dan sudah lewat batas waktu sebagai kedaluwarsa';

    public function handle(OrderService $orders): int
    {
        $count = $orders->expireOverdue();
        $this->info("{$count} pesanan ditandai kedaluwarsa.");

        return self::SUCCESS;
    }
}

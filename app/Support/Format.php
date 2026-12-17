<?php

namespace App\Support;

class Format
{
    public static function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}

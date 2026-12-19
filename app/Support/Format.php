<?php

namespace App\Support;

class Format
{
    public static function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public static function number(int|float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    /** 1536 → "1,5 KB". */
    public static function bytes(int|float|null $bytes): string
    {
        if ($bytes === null) {
            return '-';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return self::number($bytes, $i === 0 || $bytes >= 100 ? 0 : 1).' '.$units[$i];
    }

    /** Detik → "3 hari 4 jam". */
    public static function duration(int|float|null $seconds): string
    {
        if ($seconds === null) {
            return '-';
        }
        $seconds = (int) $seconds;
        if ($seconds < 60) {
            return $seconds.' detik';
        }
        $d = intdiv($seconds, 86400);
        $h = intdiv($seconds % 86400, 3600);
        $m = intdiv($seconds % 3600, 60);

        return trim(($d ? $d.' hari ' : '').($h ? $h.' jam ' : '').(! $d && $m ? $m.' menit' : ''));
    }
}

<?php

namespace App\Support;

/** Gambar mirip QR untuk mode simulasi. Bukan kode yang bisa dipindai. */
class FakeQr
{
    public static function svg(string $seed): string
    {
        $n = 25;
        $h = crc32($seed) ?: 5;
        $cells = '';

        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $finder = ($x < 8 && $y < 8) || ($x >= $n - 8 && $y < 8) || ($x < 8 && $y >= $n - 8);

                if ($finder) {
                    $ox = $x >= $n - 8 ? $x - ($n - 8) : $x;
                    $oy = $y >= $n - 8 ? $y - ($n - 8) : $y;
                    $on = ($ox === 0 || $ox === 6 || $oy === 0 || $oy === 6 || ($ox >= 2 && $ox <= 4 && $oy >= 2 && $oy <= 4))
                        && $ox < 7 && $oy < 7;
                } else {
                    $h = ($h * 1103515245 + 12345) & 0xFFFFFFFF;
                    $bits = ($h >> 16) & 3;
                    $on = $bits === 0 || ($bits === 1 && ($x + $y) % 3 === 0);
                }

                if ($on) {
                    $cells .= '<rect x="'.$x.'" y="'.$y.'" width="1" height="1"/>';
                }
            }
        }

        return '<svg viewBox="0 0 '.$n.' '.$n.'" role="img" aria-label="Contoh kode QRIS" shape-rendering="crispEdges"><rect width="'.$n.'" height="'.$n.'" fill="#fff"/><g fill="#0B1B4D">'.$cells.'</g></svg>';
    }
}

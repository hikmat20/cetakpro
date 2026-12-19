<?php

namespace App\Support;

/**
 * URL aset publik dengan penanda versi (?v=waktu ubah file). Setiap kali file
 * berubah, alamatnya ikut berubah, jadi cache Cloudflare dan browser tidak
 * menyajikan CSS/JS lama setelah deploy.
 */
class Asset
{
    public static function url(string $path): string
    {
        $file = public_path($path);
        $version = is_file($file) ? filemtime($file) : null;

        return asset($path).($version ? '?v='.$version : '');
    }
}

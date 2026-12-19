<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gambar produk ada di dua tempat:
 * - unggahan dari panel admin: disk "public" (storage/app/public/produk), ikut
 *   volume Docker sehingga tidak hilang saat container dibuat ulang;
 * - gambar contoh bawaan repo: public/images/produk.
 * Kolom "image" hanya menyimpan nama file; tempatnya dicari di sini.
 */
class ProductImage
{
    public const DIR = 'produk';

    public static function store(UploadedFile $file, string $slug): string
    {
        $name = $slug.'-'.Str::lower(Str::random(6)).'.'.$file->extension();
        $file->storeAs(self::DIR, $name, 'public');

        return $name;
    }

    public static function url(?string $image): string
    {
        if ($image && Storage::disk('public')->exists(self::DIR.'/'.$image)) {
            return asset('storage/'.self::DIR.'/'.$image);
        }

        return asset('images/produk/'.$image);
    }

    public static function exists(?string $image): bool
    {
        return $image !== null && $image !== ''
            && (Storage::disk('public')->exists(self::DIR.'/'.$image) || is_file(public_path('images/produk/'.$image)));
    }
}

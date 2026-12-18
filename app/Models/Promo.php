<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = ['code', 'percent', 'min_subtotal', 'ends_at', 'used_count', 'is_active'];

    protected function casts(): array
    {
        return ['ends_at' => 'date', 'is_active' => 'boolean'];
    }

    protected function code(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(set: fn ($v) => strtoupper(trim((string) $v)));
    }

    /** Promo aktif, belum lewat tanggal, dan (bila subtotal diberikan) memenuhi minimal belanja. */
    public static function usable(?string $code, ?int $subtotal = null): ?self
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return null;
        }

        $promo = static::where('code', $code)->where('is_active', true)->first();

        if (! $promo || ($promo->ends_at && $promo->ends_at->endOfDay()->isPast())) {
            return null;
        }

        if ($subtotal !== null && $subtotal < $promo->min_subtotal) {
            return null;
        }

        return $promo;
    }
}

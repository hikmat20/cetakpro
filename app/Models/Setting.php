<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan yang diubah dari panel admin. Nilainya menimpa config/shop.php
 * saat aplikasi berjalan (lihat AppServiceProvider::applySettings).
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /** Kunci yang boleh diatur dan tempatnya di config. */
    public const MAP = [
        'shop_name' => 'shop.name',
        'whatsapp' => 'shop.whatsapp',
        'service_fee' => 'shop.service_fee',
        'payment_expiry_hours' => 'shop.payment_expiry_hours',
        'rajaongkir_origin' => 'shop.rajaongkir.origin',
        'rajaongkir_origin_label' => 'shop.rajaongkir.origin_label',
        'rajaongkir_couriers' => 'shop.rajaongkir.couriers',
    ];

    public static function all_(): array
    {
        return Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::MAP)) {
                static::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        Cache::forget('settings');
    }
}

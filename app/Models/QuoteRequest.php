<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteRequest extends Model
{
    public const STATUSES = [
        'new' => 'Baru',
        'contacted' => 'Sudah dihubungi',
        'quoted' => 'Penawaran dikirim',
        'won' => 'Jadi pesan',
        'lost' => 'Tidak jadi',
    ];

    protected $fillable = [
        'number', 'product_id', 'user_id', 'product_name', 'spec', 'name', 'whatsapp', 'email', 'needs',
        'file_path', 'file_name', 'status', 'quoted_price', 'admin_note',
    ];

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function tone(): string
    {
        return ['new' => 'wait', 'contacted' => 'info', 'quoted' => 'info', 'won' => 'ok', 'lost' => 'bad'][$this->status] ?? 'info';
    }

    /** Tautan WhatsApp ke pelanggan (nomor 08xx diubah ke 628xx). */
    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D/', '', $this->whatsapp);
        $digits = str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;

        return 'https://wa.me/'.$digits.'?text='.rawurlencode('Halo '.$this->name.', terkait permintaan penawaran '.$this->number.' di '.config('shop.name').'.');
    }

    public static function nextNumber(): string
    {
        $prefix = 'PN-'.now()->format('ym').'-';
        $last = static::where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');

        return $prefix.str_pad((string) ((int) substr((string) $last, -4) + 1), 4, '0', STR_PAD_LEFT);
    }
}

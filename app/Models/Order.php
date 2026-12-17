<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const PENDING = 'pending_payment';

    public const PAID = 'paid';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    /** Urutan tahap produksi dan pengiriman (dipakai halaman tracking di Fase 3). */
    public const STAGES = ['paid', 'design_approved', 'printing', 'shipped', 'delivered'];

    public const LABELS = [
        'pending_payment' => 'Menunggu pembayaran',
        'paid' => 'Pembayaran diterima',
        'design_approved' => 'Desain disetujui',
        'printing' => 'Sedang dicetak',
        'shipped' => 'Dalam pengiriman',
        'delivered' => 'Pesanan diterima',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function fullAddress(): string
    {
        return $this->address.', '.$this->district.', '.$this->city.', '.$this->province.' '.$this->postal_code;
    }
}

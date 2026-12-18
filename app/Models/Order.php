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

    /** Urutan tahap setelah dibayar. Admin memajukan satu per satu. */
    public const STAGES = ['paid', 'design_check', 'production', 'packing', 'shipped', 'delivered'];

    public const LABELS = [
        'pending_payment' => 'Menunggu pembayaran',
        'paid' => 'Dibayar',
        'design_check' => 'Desain diperiksa',
        'production' => 'Produksi',
        'packing' => 'Dikemas',
        'shipped' => 'Dikirim',
        'delivered' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'refunded_at' => 'datetime',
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

    /** Tahap berikutnya, atau null bila sudah selesai, belum dibayar, atau ditutup. */
    public function nextStage(): ?string
    {
        $i = array_search($this->status, self::STAGES, true);

        return $i === false ? null : (self::STAGES[$i + 1] ?? null);
    }

    public function designsApproved(): bool
    {
        return $this->items->every(fn ($item) => $item->design_status === 'approved');
    }

    public function fullAddress(): string
    {
        return $this->address.', '.$this->district.', '.$this->city.', '.$this->province.' '.$this->postal_code;
    }
}

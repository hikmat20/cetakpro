<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    /** Tambahan harga (persen dari harga dasar) per pilihan bahan dan finishing, urut sesuai indeks. */
    public const MATERIAL_SURCHARGE = [0, 0.25, 0.55];

    public const FINISH_SURCHARGE = [0, 0.12, 0.4];

    protected $fillable = [
        'category_id', 'slug', 'name', 'spec', 'size', 'price', 'tag',
        'image', 'is_bestseller', 'is_active', 'sort_order',
        'description', 'image_alt', 'meta_title', 'meta_description', 'focus_keyword'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_bestseller' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function imageUrl(): string
    {
        return \App\Support\ProductImage::url($this->image);
    }

    /**
     * Harga untuk kombinasi bahan, finishing, dan jumlah. Indeks mengacu pada
     * urutan opsi di kategori produk. Dibulatkan ke Rp 500 terdekat.
     */
    public function priceFor(int $material, int $finish, int $quantity): int
    {
        $quantities = $this->category->quantities();
        $multiplier = (float) ($quantities[$quantity]['multiplier'] ?? 1);

        $base = $this->price;
        $extra = $base * (self::MATERIAL_SURCHARGE[$material] ?? 0)
            + $base * (self::FINISH_SURCHARGE[$finish] ?? 0);

        return max(500, (int) (round(($base + $extra) * $multiplier / 500) * 500));
    }

    public function discountedPrice(int $percent): int
    {
        return (int) (round($this->price * (1 - $percent / 100) / 500) * 500);
    }

    /** Apakah indeks pilihan valid untuk kategori produk ini. */
    public function hasOptions(int $material, int $finish, int $quantity): bool
    {
        return isset($this->category->materials()[$material])
            && isset($this->category->finishes()[$finish])
            && isset($this->category->quantities()[$quantity]);
    }
}

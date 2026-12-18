<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['slug', 'name', 'options', 'sort_order', 'is_active', 'meta_title', 'meta_description', 'focus_keyword'];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function materials(): array
    {
        return $this->options['materials'] ?? [];
    }

    public function finishes(): array
    {
        return $this->options['finishes'] ?? [];
    }

    /** @return array<int, array{label: string, amount: int, multiplier: float}> */
    public function quantities(): array
    {
        return $this->options['quantities'] ?? [];
    }
}

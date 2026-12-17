<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class MenuItem extends Model
{
    protected $fillable = [
        'parent_id', 'label', 'type', 'category_id', 'url', 'icon',
        'location', 'sort_order', 'is_active', 'open_in_new_tab',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'open_in_new_tab' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function scopeAt(Builder $query, string $location): Builder
    {
        return $query->where('location', $location)
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function href(): string
    {
        if ($this->type === 'category' && $this->category) {
            return route('products.index', ['kategori' => $this->category->slug]);
        }

        return url($this->url ?: '/');
    }

    public function isActive(Request $request): bool
    {
        if ($this->type === 'category' && $this->category) {
            return $request->routeIs('products.index')
                && $request->query('kategori') === $this->category->slug;
        }

        $path = '/'.ltrim((string) parse_url($this->href(), PHP_URL_PATH), '/');
        $current = '/'.ltrim($request->path(), '/');

        if ($path === '/produk' && $request->filled('kategori')) {
            return false;
        }

        return $path === $current;
    }
}

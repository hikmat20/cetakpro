<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Halaman informasi: Syarat & Ketentuan, Kebijakan Privasi, Tentang Kami, dan halaman lain dari admin. */
class Page extends Model
{
    protected $fillable = ['slug', 'title', 'body', 'meta_title', 'meta_description', 'focus_keyword', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Isi dalam Markdown, HTML mentah dibuang. */
    public function html(): string
    {
        return Str::markdown((string) $this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function plainText(): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($this->html())));
    }
}

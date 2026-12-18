<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoPage extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'meta_title', 'meta_description', 'focus_keyword'];

    public const PAGES = ['home' => 'Beranda', 'products' => 'Semua Produk'];
}

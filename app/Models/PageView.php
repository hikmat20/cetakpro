<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    // "day" sengaja tanpa cast: disimpan sebagai teks Y-m-d agar filter tanggal sama di SQLite dan MySQL.
    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
            'signed_in' => 'boolean',
        ];
    }
}

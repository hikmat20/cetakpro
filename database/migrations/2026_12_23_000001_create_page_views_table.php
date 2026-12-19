<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan kunjungan halaman toko. Tidak menyimpan IP atau user agent:
     * "visitor" adalah hash yang berganti tiap hari, cukup untuk menghitung
     * pengunjung unik per hari tanpa bisa melacak orang dari hari ke hari.
     */
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->dateTime('viewed_at');
            $table->string('path', 255);
            $table->string('route', 80)->nullable();
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('response_ms')->nullable();
            $table->string('referrer', 120)->nullable();
            $table->string('utm_source', 60)->nullable();
            $table->string('device', 10);
            $table->char('country', 2)->nullable();
            $table->char('visitor', 16);
            $table->boolean('signed_in')->default(false);

            $table->index('day');
            $table->index(['day', 'path']);
            $table->index(['day', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};

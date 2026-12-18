<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description')->nullable()->after('spec');
            $table->string('image_alt')->nullable()->after('image');
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('focus_keyword')->nullable();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('focus_keyword')->nullable();
        });

        // Halaman tetap: home, products
        Schema::create('seo_pages', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('focus_keyword')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_pages');
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn(['meta_title', 'meta_description', 'focus_keyword']));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['description', 'image_alt', 'meta_title', 'meta_description', 'focus_keyword']));
    }
};

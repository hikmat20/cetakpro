<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // null: tidak perlu refund; pending: perlu dikembalikan; done: sudah dikembalikan
            $table->string('refund_status', 10)->nullable()->after('status');
            $table->string('refund_note')->nullable()->after('refund_status');
            $table->timestamp('refunded_at')->nullable()->after('shipped_at');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('design_revision')->default(0)->after('design_note');
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('body')->nullable(); // Markdown sederhana
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('focus_keyword')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('design_revision'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['refund_status', 'refund_note', 'refunded_at']));
    }
};

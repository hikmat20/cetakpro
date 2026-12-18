<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // customer | owner | operator. Operator hanya bisa mengelola pesanan.
            $table->string('role', 20)->default('customer')->after('phone')->index();
            $table->string('theme', 10)->nullable()->after('role'); // light | dark | auto (panel admin)
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_number')->nullable()->after('courier_label');
            $table->timestamp('shipped_at')->nullable()->after('paid_at');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('design_status', 20)->default('pending')->after('design_file_name'); // pending | approved | revision
            $table->string('design_note')->nullable()->after('design_status');
        });

        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->unsignedTinyInteger('percent');
            $table->unsignedInteger('min_subtotal')->default(0);
            $table->date('ends_at')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('promos');
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['design_status', 'design_note']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['tracking_number', 'shipped_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'theme']));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // PN-TTTT-NNNN
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name')->nullable();
            $table->string('spec')->nullable();
            $table->string('name');
            $table->string('whatsapp', 20);
            $table->string('email');
            $table->text('needs');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('status', 12)->default('new')->index(); // new | contacted | quoted | won | lost
            $table->unsignedInteger('quoted_price')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_requests');
    }
};

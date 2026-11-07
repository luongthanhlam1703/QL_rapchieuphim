<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ghe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_chieu_id')->constrained('phong_chieu')->onDelete('cascade');
            $table->string('ky_hieu_ghe'); // VD: A1, A2, B5...
            $table->enum('loai_ghe', ['thuong', 'vip', 'doi'])->default('thuong');
            $table->decimal('gia_them', 10, 0)->default(0); // phụ thu so với giá vé gốc (VIP/đôi thường đắt hơn)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ghe');
    }
};
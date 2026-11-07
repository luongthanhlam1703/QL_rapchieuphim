<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suat_chieu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phim_id')->constrained('phim')->onDelete('cascade');
            $table->foreignId('phong_chieu_id')->constrained('phong_chieu')->onDelete('cascade');
            $table->date('ngay_chieu');
            $table->time('gio_bat_dau');
            $table->time('gio_ket_thuc');
            $table->decimal('gia_ve_goc', 10, 0); // giá vé gốc, cộng thêm gia_them của ghế
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suat_chieu');
    }
};
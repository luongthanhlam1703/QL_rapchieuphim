<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ve_giam_gia', function (Blueprint $table): void {
            $table->id();
            $table->string('ma_giam_gia', 60)->unique();
            $table->string('ten_chuong_trinh');
            $table->text('mo_ta')->nullable();
            $table->enum('loai_giam', ['phan_tram', 'so_tien'])->default('phan_tram');
            $table->unsignedInteger('gia_tri_giam');
            $table->unsignedBigInteger('giam_toi_da')->nullable();
            $table->unsignedBigInteger('don_hang_toi_thieu')->default(0);
            $table->unsignedInteger('so_luong')->nullable();
            $table->unsignedInteger('so_luong_da_dung')->default(0);
            $table->timestamp('bat_dau_luc')->nullable();
            $table->timestamp('ket_thuc_luc')->nullable();
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestamps();

            $table->index(['dang_hoat_dong', 'bat_dau_luc', 'ket_thuc_luc']);
            $table->index('don_hang_toi_thieu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ve_giam_gia');
    }
};

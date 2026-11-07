<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhan_vien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chi_nhanh_id')->nullable()->constrained('chi_nhanh')->onDelete('set null');
            $table->string('ho_ten');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('so_dien_thoai', 15)->nullable();
            $table->enum('vai_tro', [
                'admin',
                'chu',
                'quan_ly',
                'thu_ngan',
                'nhan_vien_ban_ve',
                'nhan_vien_dich_vu',
                'nhan_vien_soat_ve',
                'ky_thuat_vien',
            ]);
            $table->enum('trang_thai', ['dang_lam', 'da_nghi'])->default('dang_lam');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nhan_vien');
    }
};
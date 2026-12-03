<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doi_soat_bao_phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thanh_toan_bao_phong_id')->constrained('thanh_toan_bao_phong');
            $table->string('ma_online', 48)->unique();
            $table->string('ket_qua', 20);
            $table->string('ma_chung_tu', 80);
            $table->string('ma_giao_dich', 30)->nullable();
            $table->text('ghi_chu');
            $table->foreignId('nhan_vien_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->dateTime('phat_sinh_luc')->nullable();
            $table->string('ma_giao_dich_phat_sinh', 30)->nullable();
            $table->dateTime('da_hoan_phat_sinh_luc')->nullable();
            $table->string('chung_tu_hoan_phat_sinh', 80)->nullable();
            $table->text('ghi_chu_hoan_phat_sinh')->nullable();
            $table->foreignId('hoan_phat_sinh_boi')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('chot_ca_thu_ngan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phan_ca_id')->unique()->constrained('phan_ca');
            $table->json('so_he_thong');
            $table->json('so_thuc_te');
            $table->text('ghi_chu_thu_ngan')->nullable();
            $table->text('ghi_chu_quan_ly')->nullable();
            $table->dateTime('xac_nhan_luc')->nullable();
            $table->foreignId('xac_nhan_boi')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chot_ca_thu_ngan');
        Schema::dropIfExists('doi_soat_bao_phong');
    }
};

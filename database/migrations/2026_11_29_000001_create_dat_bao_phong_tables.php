<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dat_bao_phong', function (Blueprint $table) {
            $table->id();
            $table->string('ma_don', 24)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('chi_nhanh_id')->constrained('chi_nhanh');
            $table->foreignId('phong_chieu_id')->nullable()->constrained('phong_chieu');
            $table->string('loai_khach', 12);
            $table->string('ten_to_chuc')->nullable();
            $table->string('nguoi_lien_he');
            $table->string('email');
            $table->string('dien_thoai', 24);
            $table->unsignedInteger('so_khach');
            $table->dateTime('mong_muon_bat_dau');
            $table->dateTime('mong_muon_ket_thuc');
            $table->text('yeu_cau')->nullable();
            $table->string('cach_tra', 12);
            $table->string('trang_thai', 24)->default('cho_duyet');
            $table->dateTime('bat_dau')->nullable();
            $table->dateTime('ket_thuc')->nullable();
            $table->dateTime('han_thanh_toan')->nullable();
            $table->dateTime('chap_nhan_luc')->nullable();
            $table->unsignedBigInteger('tong_tien')->default(0);
            $table->unsignedBigInteger('da_thu')->default(0);
            $table->unsignedBigInteger('da_hoan')->default(0);
            $table->string('ma_hoan_tien', 80)->nullable()->unique();
            $table->dateTime('huy_luc')->nullable();
            $table->foreignId('huy_boi')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->text('phan_hoi')->nullable();
            $table->string('ma_vao_rap', 48)->nullable()->unique();
            $table->dateTime('don_doan_luc')->nullable();
            $table->foreignId('don_doan_boi')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->timestamps();
            $table->index(['phong_chieu_id', 'trang_thai', 'bat_dau', 'ket_thuc'], 'dat_bao_phong_lich_idx');
            $table->index(['chi_nhanh_id', 'trang_thai']);
        });

        Schema::create('thanh_toan_bao_phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dat_bao_phong_id')->constrained('dat_bao_phong');
            $table->string('loai', 12);
            $table->unsignedBigInteger('so_tien');
            $table->string('phuong_thuc', 16)->nullable();
            $table->string('ma_giao_dich', 80)->nullable();
            $table->string('ma_online', 48)->nullable()->unique();
            $table->dateTime('online_het_han')->nullable();
            $table->dateTime('can_doi_soat_luc')->nullable();
            $table->dateTime('da_thu_luc')->nullable();
            $table->foreignId('thu_boi')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->timestamps();
            $table->unique(['dat_bao_phong_id', 'loai']);
            $table->unique(['phuong_thuc', 'ma_giao_dich']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thanh_toan_bao_phong');
        Schema::dropIfExists('dat_bao_phong');
    }
};

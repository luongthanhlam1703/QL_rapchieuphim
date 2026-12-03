<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hoan_tien_tai_quay', function (Blueprint $table) {
            $table->id();
            $table->string('ma_phieu')->unique();
            $table->foreignId('chi_nhanh_id')->constrained('chi_nhanh')->restrictOnDelete();
            $table->foreignId('nhan_vien_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->string('ten_nhan_vien');
            $table->string('ma_don');
            $table->unsignedBigInteger('so_tien');
            $table->string('ly_do', 500);
            $table->string('phuong_thuc')->default('tien_mat');
            $table->timestamps();
            $table->index(['chi_nhanh_id', 'created_at']);
        });
        Schema::create('hoan_tien_ve', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hoan_tien_tai_quay_id')->constrained('hoan_tien_tai_quay')->restrictOnDelete();
            $table->foreignId('ve_id')->unique()->constrained('ve')->restrictOnDelete();
            $table->string('ma_ve');
            $table->unsignedBigInteger('so_tien');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hoan_tien_ve');
        Schema::dropIfExists('hoan_tien_tai_quay');
    }
};

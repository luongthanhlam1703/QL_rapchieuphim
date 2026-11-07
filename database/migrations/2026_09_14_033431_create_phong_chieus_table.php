<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phong_chieu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chi_nhanh_id')->constrained('chi_nhanh')->onDelete('cascade');
            $table->string('ten_phong');
            $table->integer('suc_chua')->default(0); // tổng số ghế
            $table->enum('trang_thai', ['hoat_dong', 'bao_tri'])->default('hoat_dong');
            $table->text('ghi_chu')->nullable(); // ghi chú của Kỹ thuật viên khi báo hỏng
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phong_chieu');
    }
};
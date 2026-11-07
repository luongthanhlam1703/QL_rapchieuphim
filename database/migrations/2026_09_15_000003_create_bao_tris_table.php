<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bao_tri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_chieu_id')->constrained('phong_chieu')->onDelete('cascade');
            $table->foreignId('ghe_id')->nullable()->constrained('ghe')->onDelete('set null');
            $table->foreignId('nhan_vien_bao_id')->nullable()->constrained('nhan_vien')->onDelete('set null');
            $table->string('tieu_de');
            $table->text('mo_ta')->nullable();
            $table->enum('muc_do', ['nhe', 'vua', 'nang'])->default('vua');
            $table->enum('trang_thai', ['moi', 'dang_xu_ly', 'da_sua'])->default('moi');
            $table->timestamp('thoi_gian_bao')->nullable();
            $table->timestamp('thoi_gian_hoan_tat')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bao_tri');
    }
};

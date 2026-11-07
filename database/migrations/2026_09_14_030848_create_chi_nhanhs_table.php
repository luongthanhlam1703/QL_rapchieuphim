<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chi_nhanh', function (Blueprint $table) {
            $table->id();
            $table->string('ten_chi_nhanh');
            $table->string('dia_chi');
            $table->string('so_dien_thoai', 15)->nullable();
            $table->enum('trang_thai', ['hoat_dong', 'tam_ngung'])->default('hoat_dong');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chi_nhanh');
    }
};
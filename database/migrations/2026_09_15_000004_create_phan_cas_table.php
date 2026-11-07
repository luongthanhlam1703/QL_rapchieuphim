<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phan_ca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chi_nhanh_id')->constrained('chi_nhanh')->onDelete('cascade');
            $table->foreignId('nhan_vien_id')->constrained('nhan_vien')->onDelete('cascade');
            $table->date('ngay_lam');
            $table->time('gio_bat_dau');
            $table->time('gio_ket_thuc');
            $table->enum('trang_thai', ['di_lam', 'nghi', 'co_phep'])->default('di_lam');
            $table->text('ghi_chu')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phan_ca');
    }
};

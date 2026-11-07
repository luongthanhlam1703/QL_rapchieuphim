<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phim', function (Blueprint $table) {
            $table->id();
            $table->string('ten_phim');
            $table->text('mo_ta')->nullable();
            $table->string('the_loai');
            $table->integer('thoi_luong'); // đơn vị: phút
            $table->string('dao_dien')->nullable();
            $table->string('dien_vien')->nullable();
            $table->string('poster')->nullable(); // đường dẫn ảnh poster
            $table->string('trailer_url')->nullable();
            $table->date('ngay_khoi_chieu')->nullable();
            $table->enum('trang_thai', ['dang_chieu', 'sap_chieu', 'ngung_chieu'])->default('sap_chieu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phim');
    }
};
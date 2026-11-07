<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ve', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('suat_chieu_id')->constrained('suat_chieu')->onDelete('cascade');
            $table->foreignId('ghe_id')->constrained('ghe')->onDelete('cascade');
            $table->string('ma_ve')->unique(); // mã vé hiển thị QR
            $table->decimal('tong_tien', 10, 0);
            $table->enum('trang_thai', ['da_thanh_toan', 'da_huy'])->default('da_thanh_toan');
            $table->enum('nguon_dat', ['online', 'truc_tiep'])->default('online');
            $table->boolean('da_soat_ve')->default(false); // Nhân viên soát vé đánh dấu khi quét QR
            $table->timestamps();

            // Đảm bảo 1 ghế trong 1 suất chiếu chỉ được đặt thành công 1 lần
            $table->unique(['suat_chieu_id', 'ghe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ve');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_gia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('phim_id')->constrained('phim')->onDelete('cascade');
            $table->tinyInteger('so_sao'); // 1 đến 5
            $table->text('binh_luan')->nullable();
            $table->boolean('an_hien')->default(true); // Admin dùng để ẩn bình luận không phù hợp
            $table->timestamps();

            // 1 khách chỉ đánh giá 1 phim 1 lần (có thể sửa lại sau)
            $table->unique(['user_id', 'phim_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_gia');
    }
};
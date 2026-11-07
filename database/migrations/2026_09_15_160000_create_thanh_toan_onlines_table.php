<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thanh_toan_online', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ma_don')->unique();
            $table->string('cong_thanh_toan', 30);
            $table->json('ve_ids');
            $table->decimal('tong_tien', 12, 0);
            $table->string('trang_thai', 30)->default('cho_thanh_toan');
            $table->json('du_lieu_gui')->nullable();
            $table->json('du_lieu_nhan')->nullable();
            $table->timestamp('thanh_toan_luc')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thanh_toan_online');
    }
};

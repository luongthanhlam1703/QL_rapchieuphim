<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhat_ky_dang_nhap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nhan_vien_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->string('email');
            $table->enum('ket_qua', ['thanh_cong', 'that_bai', 'dang_xuat']);
            $table->string('ly_do')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['nhan_vien_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nhat_ky_dang_nhap');
    }
};

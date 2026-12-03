<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhat_ky_thao_tac', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chi_nhanh_id')->index()->constrained('chi_nhanh');
            $table->foreignId('nguoi_thuc_hien_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->string('hanh_dong', 60);
            $table->string('doi_tuong_loai', 40);
            $table->unsignedBigInteger('doi_tuong_id')->nullable();
            $table->foreignId('nhan_vien_lien_quan_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->string('tom_tat', 500);
            $table->json('truoc')->nullable();
            $table->json('sau')->nullable();
            $table->timestamp('created_at');
            $table->index(['chi_nhanh_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nhat_ky_thao_tac');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bao_tri', function (Blueprint $table) {
            $table->dateTime('nhan_sua_luc')->nullable();
            $table->text('ghi_chu_sua')->nullable();
        });
        Schema::create('nhat_ky_quan_tri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nhan_vien_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->string('nguoi_thuc_hien');
            $table->string('doi_tuong', 60);
            $table->unsignedBigInteger('doi_tuong_id');
            $table->string('thao_tac', 20);
            $table->json('truoc')->nullable();
            $table->json('sau')->nullable();
            $table->timestamps();
            $table->index(['doi_tuong', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nhat_ky_quan_tri');
        Schema::table('bao_tri', fn (Blueprint $table) => $table->dropColumn(['nhan_sua_luc', 'ghi_chu_sua']));
    }
};

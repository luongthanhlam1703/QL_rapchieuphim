<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phan_ca', function (Blueprint $table) {
            $table->timestamp('bat_dau_thuc_te')->nullable();
            $table->timestamp('ket_thuc_thuc_te')->nullable();
        });
        Schema::create('yeu_cau_ca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chi_nhanh_id')->constrained('chi_nhanh');
            $table->foreignId('nhan_vien_id')->constrained('nhan_vien');
            $table->foreignId('phan_ca_id')->nullable()->constrained('phan_ca')->nullOnDelete();
            $table->foreignId('nhan_vien_thay_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->string('loai', 20);
            $table->string('trang_thai', 20)->default('cho_duyet');
            $table->text('ly_do');
            $table->json('ca_goc');
            $table->foreignId('nguoi_duyet_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->text('phan_hoi')->nullable();
            $table->timestamp('duyet_luc')->nullable();
            $table->timestamps();
            $table->index(['chi_nhanh_id', 'trang_thai']);
            $table->index(['phan_ca_id', 'trang_thai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yeu_cau_ca');
        Schema::table('phan_ca', fn (Blueprint $table) => $table->dropColumn(['bat_dau_thuc_te', 'ket_thuc_thuc_te']));
    }
};

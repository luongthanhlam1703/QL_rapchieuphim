<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nhan_vien', function (Blueprint $table) {
            $table->dateTime('dang_nhap_cuoi_luc')->nullable()->after('trang_thai');
            $table->dateTime('hoat_dong_cuoi_luc')->nullable()->after('dang_nhap_cuoi_luc');
        });
    }

    public function down(): void
    {
        Schema::table('nhan_vien', function (Blueprint $table) {
            $table->dropColumn(['dang_nhap_cuoi_luc', 'hoat_dong_cuoi_luc']);
        });
    }
};

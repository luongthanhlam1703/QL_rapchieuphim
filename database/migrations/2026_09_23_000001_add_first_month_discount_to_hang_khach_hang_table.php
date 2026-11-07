<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hang_khach_hang', function (Blueprint $table): void {
            $table->unsignedTinyInteger('giam_gia_dau_thang_phan_tram')->default(0)->after('dang_hoat_dong');
            $table->unsignedBigInteger('giam_gia_dau_thang_toi_da')->nullable()->after('giam_gia_dau_thang_phan_tram');
        });
    }

    public function down(): void
    {
        Schema::table('hang_khach_hang', function (Blueprint $table): void {
            $table->dropColumn([
                'giam_gia_dau_thang_phan_tram',
                'giam_gia_dau_thang_toi_da',
            ]);
        });
    }
};

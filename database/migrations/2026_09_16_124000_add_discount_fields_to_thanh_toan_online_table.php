<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('thanh_toan_online', function (Blueprint $table): void {
            $table->string('ma_giam_gia', 60)->nullable()->after('tong_tien');
            $table->unsignedBigInteger('tong_tien_goc')->nullable()->after('ma_giam_gia');
            $table->unsignedBigInteger('tien_giam')->default(0)->after('tong_tien_goc');
        });
    }

    public function down(): void
    {
        Schema::table('thanh_toan_online', function (Blueprint $table): void {
            $table->dropColumn(['ma_giam_gia', 'tong_tien_goc', 'tien_giam']);
        });
    }
};

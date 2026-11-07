<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->timestamp('giu_den')->nullable()->after('nguon_dat');
            $table->index(['trang_thai', 'nguon_dat', 'giu_den'], 've_trang_thai_nguon_dat_giu_den_index');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("UPDATE ve SET giu_den = datetime(created_at, '+5 minutes') WHERE trang_thai = 'cho_thanh_toan' AND nguon_dat = 'online'");

            return;
        }

        DB::statement("UPDATE ve SET giu_den = DATE_ADD(created_at, INTERVAL 5 MINUTE) WHERE trang_thai = 'cho_thanh_toan' AND nguon_dat = 'online'");
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropIndex('ve_trang_thai_nguon_dat_giu_den_index');
            $table->dropColumn('giu_den');
        });
    }
};

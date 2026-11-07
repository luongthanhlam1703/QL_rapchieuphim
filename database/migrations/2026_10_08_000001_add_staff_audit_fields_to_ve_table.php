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
            $table->foreignId('ban_boi_id')->nullable()->after('huy_luc')->constrained('nhan_vien')->nullOnDelete();
            $table->foreignId('thu_boi_id')->nullable()->after('ban_boi_id')->constrained('nhan_vien')->nullOnDelete();
            $table->dateTime('thu_luc')->nullable()->after('thu_boi_id');
            $table->foreignId('soat_boi_id')->nullable()->after('thu_luc')->constrained('nhan_vien')->nullOnDelete();
        });

        $nhanViensTheoTen = DB::table('nhan_vien')
            ->select('ho_ten', DB::raw('MIN(id) as id'), DB::raw('COUNT(*) as so_luong'))
            ->groupBy('ho_ten')
            ->having('so_luong', '=', 1)
            ->pluck('id', 'ho_ten');

        foreach ($nhanViensTheoTen as $hoTen => $nhanVienId) {
            DB::table('ve')
                ->whereNull('soat_boi_id')
                ->where('soat_boi', $hoTen)
                ->update(['soat_boi_id' => $nhanVienId]);
        }
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ban_boi_id');
            $table->dropConstrainedForeignId('thu_boi_id');
            $table->dropColumn('thu_luc');
            $table->dropConstrainedForeignId('soat_boi_id');
        });
    }
};

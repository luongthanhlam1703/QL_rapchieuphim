<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('tong_tien_da_chi')->default(0)->after('diem_tich_luy');
        });

        $capBac = function (int $tongTien): string {
            return match (true) {
                $tongTien >= 10000000 => 'Diamond',
                $tongTien >= 5000000 => 'Platinum',
                $tongTien >= 2000000 => 'Gold',
                $tongTien >= 500000 => 'Bạc',
                default => 'Đồng',
            };
        };

        DB::table('users')->update([
            'tong_tien_da_chi' => 0,
            'cap_bac' => 'Đồng',
        ]);

        DB::table('ve')
            ->select('user_id', DB::raw('SUM(tong_tien) as tong_tien'))
            ->whereNotNull('user_id')
            ->where('trang_thai', 'da_thanh_toan')
            ->groupBy('user_id')
            ->get()
            ->each(function ($dong) use ($capBac): void {
                $tongTien = (int) $dong->tong_tien;

                DB::table('users')->where('id', $dong->user_id)->update([
                    'diem_tich_luy' => $tongTien,
                    'tong_tien_da_chi' => $tongTien,
                    'cap_bac' => $capBac($tongTien),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tong_tien_da_chi');
        });
    }
};

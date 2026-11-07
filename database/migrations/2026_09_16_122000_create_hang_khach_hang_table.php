<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hang_khach_hang', function (Blueprint $table): void {
            $table->id();
            $table->string('ma_hang', 50)->unique();
            $table->string('ten_hang', 100);
            $table->unsignedBigInteger('muc_chi_tieu_tu')->default(0);
            $table->unsignedBigInteger('muc_chi_tieu_den')->nullable();
            $table->text('mo_ta')->nullable();
            $table->unsignedInteger('thu_tu')->default(0);
            $table->boolean('dang_hoat_dong')->default(true);
            $table->timestamps();
        });

        DB::table('hang_khach_hang')->insert([
            [
                'ma_hang' => 'dong',
                'ten_hang' => 'Đồng',
                'muc_chi_tieu_tu' => 0,
                'muc_chi_tieu_den' => 499999,
                'mo_ta' => 'Khách hàng mới hoặc chưa đạt mức chi tiêu lên hạng.',
                'thu_tu' => 1,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ma_hang' => 'bac',
                'ten_hang' => 'Bạc',
                'muc_chi_tieu_tu' => 500000,
                'muc_chi_tieu_den' => 1000000,
                'mo_ta' => 'Tổng chi tiêu từ 500.000 đ đến 1.000.000 đ.',
                'thu_tu' => 2,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ma_hang' => 'vang',
                'ten_hang' => 'Vàng',
                'muc_chi_tieu_tu' => 1000001,
                'muc_chi_tieu_den' => 2000000,
                'mo_ta' => 'Tổng chi tiêu từ 1.000.001 đ đến 2.000.000 đ.',
                'thu_tu' => 3,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ma_hang' => 'bach_kim',
                'ten_hang' => 'Bạch kim',
                'muc_chi_tieu_tu' => 2000001,
                'muc_chi_tieu_den' => 5000000,
                'mo_ta' => 'Tổng chi tiêu từ 2.000.001 đ đến 5.000.000 đ.',
                'thu_tu' => 4,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ma_hang' => 'kim_cuong',
                'ten_hang' => 'Kim cương',
                'muc_chi_tieu_tu' => 5000001,
                'muc_chi_tieu_den' => null,
                'mo_ta' => 'Tổng chi tiêu từ 5.000.001 đ trở lên.',
                'thu_tu' => 5,
                'dang_hoat_dong' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('hang_khach_hang');
    }
};

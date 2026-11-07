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
            $table->string('ma_dat_ve')->nullable()->after('ma_ve');
            $table->string('loai_khach', 30)->nullable()->after('nguon_dat');

            $table->string('bill_ten_rap')->nullable()->after('loai_khach');
            $table->string('bill_dia_chi_rap')->nullable()->after('bill_ten_rap');
            $table->string('bill_hotline_rap', 30)->nullable()->after('bill_dia_chi_rap');
            $table->string('bill_ten_khach')->nullable()->after('bill_hotline_rap');
            $table->string('bill_email')->nullable()->after('bill_ten_khach');
            $table->string('bill_sdt', 30)->nullable()->after('bill_email');
            $table->string('bill_ten_phim')->nullable()->after('bill_sdt');
            $table->date('bill_ngay_chieu')->nullable()->after('bill_ten_phim');
            $table->time('bill_gio_chieu')->nullable()->after('bill_ngay_chieu');
            $table->string('bill_phong_chieu')->nullable()->after('bill_gio_chieu');
            $table->string('bill_ghe_ngoi')->nullable()->after('bill_phong_chieu');
            $table->string('bill_loai_ve', 60)->nullable()->after('bill_ghe_ngoi');
            $table->decimal('bill_tien_ve', 12, 0)->nullable()->after('bill_loai_ve');
            $table->decimal('bill_tien_combo', 12, 0)->default(0)->after('bill_tien_ve');
            $table->decimal('bill_tien_giam', 12, 0)->default(0)->after('bill_tien_combo');
            $table->decimal('bill_tong_tien', 12, 0)->nullable()->after('bill_tien_giam');
            $table->string('bill_phuong_thuc', 60)->nullable()->after('bill_tong_tien');
            $table->string('bill_trang_thai_thanh_toan', 60)->nullable()->after('bill_phuong_thuc');
            $table->timestamp('bill_ngay_giao_dich')->nullable()->after('bill_trang_thai_thanh_toan');

            $table->index('ma_dat_ve', 've_ma_dat_ve_index');
            $table->index('loai_khach', 've_loai_khach_index');
        });

        DB::table('ve')->orderBy('id')->chunkById(200, function ($ves): void {
            foreach ($ves as $ve) {
                DB::table('ve')
                    ->where('id', $ve->id)
                    ->update([
                        'ma_dat_ve' => $ve->ma_ve,
                        'loai_khach' => $ve->user_id ? 'khach_hang' : ($ve->guest_session_id ? 'khach_vang_lai' : 'truc_tiep'),
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropIndex('ve_loai_khach_index');
            $table->dropIndex('ve_ma_dat_ve_index');
            $table->dropColumn([
                'ma_dat_ve',
                'loai_khach',
                'bill_ten_rap',
                'bill_dia_chi_rap',
                'bill_hotline_rap',
                'bill_ten_khach',
                'bill_email',
                'bill_sdt',
                'bill_ten_phim',
                'bill_ngay_chieu',
                'bill_gio_chieu',
                'bill_phong_chieu',
                'bill_ghe_ngoi',
                'bill_loai_ve',
                'bill_tien_ve',
                'bill_tien_combo',
                'bill_tien_giam',
                'bill_tong_tien',
                'bill_phuong_thuc',
                'bill_trang_thai_thanh_toan',
                'bill_ngay_giao_dich',
            ]);
        });
    }
};

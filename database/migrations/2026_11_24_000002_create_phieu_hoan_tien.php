<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table) {
            $table->dateTime('huy_cho_xac_nhan_den')->nullable()->index();
            $table->json('huy_du_lieu_cho')->nullable();
        });

        Schema::create('phieu_hoan_tien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ve_id')->unique()->constrained('ve')->restrictOnDelete();
            $table->foreignId('chi_nhanh_id')->index()->constrained('chi_nhanh')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ma_don')->nullable();
            $table->string('nguon_dat');
            $table->string('phuong_thuc');
            $table->unsignedBigInteger('so_tien_ve');
            $table->unsignedBigInteger('so_tien_khong_hoan')->default(0);
            $table->unsignedBigInteger('so_tien_hoan');
            $table->string('nguon_huy');
            $table->string('ly_do', 500)->nullable();
            $table->string('anh_minh_chung')->nullable();
            $table->string('trang_thai')->default('cho_xu_ly');
            $table->foreignId('nhan_vien_xu_ly_id')->nullable()->constrained('nhan_vien')->nullOnDelete();
            $table->dateTime('nhan_xu_ly_luc')->nullable();
            $table->dateTime('hoan_tat_luc')->nullable();
            $table->string('ma_giao_dich_hoan', 100)->nullable();
            $table->string('ghi_chu_xu_ly', 500)->nullable();
            $table->timestamps();
            $table->index(['chi_nhanh_id', 'trang_thai']);
        });

        DB::table('ve')->join('suat_chieu', 'suat_chieu.id', '=', 've.suat_chieu_id')
            ->join('phong_chieu', 'phong_chieu.id', '=', 'suat_chieu.phong_chieu_id')
            ->where('ve.nguon_dat', 'online')->where('ve.trang_thai', 'da_huy')
            ->whereNotNull('ve.bill_ngay_giao_dich')
            ->select('ve.id', 've.user_id', 've.ma_dat_ve', 've.tong_tien', 've.ly_do_huy', 've.huy_luc', 'phong_chieu.chi_nhanh_id')
            ->chunkById(200, function ($ves) {
                foreach ($ves as $ve) {
                    $don = DB::table('thanh_toan_online')->whereJsonContains('ve_ids', $ve->id)
                        ->whereIn('trang_thai', ['da_thanh_toan', 'thanh_cong'])->latest('id')->value('ma_don');
                    DB::table('phieu_hoan_tien')->insertOrIgnore([
                        've_id' => $ve->id, 'chi_nhanh_id' => $ve->chi_nhanh_id, 'user_id' => $ve->user_id,
                        'ma_don' => $don ?: $ve->ma_dat_ve, 'nguon_dat' => 'online', 'phuong_thuc' => 'cong_thanh_toan',
                        'so_tien_ve' => $ve->tong_tien, 'so_tien_hoan' => $ve->tong_tien,
                        'nguon_huy' => 'khach_tu_huy', 'ly_do' => mb_substr($ve->ly_do_huy ?? '', 0, 500) ?: null,
                        'created_at' => $ve->huy_luc ?? now(), 'updated_at' => now(),
                    ]);
                }
            }, 've.id', 'id');
    }

    public function down(): void
    {
        Schema::dropIfExists('phieu_hoan_tien');
        Schema::table('ve', function (Blueprint $table) {
            $table->dropIndex(['huy_cho_xac_nhan_den']);
            $table->dropColumn(['huy_cho_xac_nhan_den', 'huy_du_lieu_cho']);
        });
    }
};

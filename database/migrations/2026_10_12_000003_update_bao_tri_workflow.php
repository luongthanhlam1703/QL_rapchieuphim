<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bao_tri MODIFY trang_thai ENUM('moi','dang_xu_ly','da_sua','hoan_tat','tu_choi') NOT NULL DEFAULT 'moi'");
        }

        Schema::table('bao_tri', function (Blueprint $table) {
            $table->foreignId('quan_ly_xac_nhan_id')->nullable()->after('nhan_vien_xu_ly_id')->constrained('nhan_vien')->nullOnDelete();
            $table->dateTime('xac_nhan_tam_dung_luc')->nullable()->after('quan_ly_xac_nhan_id');
            $table->foreignId('quan_ly_mo_lai_id')->nullable()->after('xac_nhan_tam_dung_luc')->constrained('nhan_vien')->nullOnDelete();
            $table->dateTime('mo_lai_luc')->nullable()->after('quan_ly_mo_lai_id');
            $table->string('ly_do_tu_choi', 500)->nullable()->after('mo_lai_luc');
        });

        // Dữ liệu cũ: trước đây báo mới đã tự dừng phòng, nên chuyển thành đang xử lý.
        DB::table('bao_tri')->where('trang_thai', 'moi')->update([
            'trang_thai' => 'dang_xu_ly',
            'xac_nhan_tam_dung_luc' => DB::raw('COALESCE(thoi_gian_bao, created_at)'),
        ]);

        // Dữ liệu cũ đã sửa xong từng tự mở phòng, nên coi như quy trình đã hoàn tất.
        DB::table('bao_tri')->where('trang_thai', 'da_sua')->update([
            'trang_thai' => 'hoan_tat',
            'mo_lai_luc' => DB::raw('COALESCE(thoi_gian_hoan_tat, updated_at)'),
        ]);
    }

    public function down(): void
    {
        DB::table('bao_tri')->where('trang_thai', 'tu_choi')->update(['trang_thai' => 'moi']);
        DB::table('bao_tri')->where('trang_thai', 'hoan_tat')->update(['trang_thai' => 'da_sua']);

        Schema::table('bao_tri', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quan_ly_xac_nhan_id');
            $table->dropColumn('xac_nhan_tam_dung_luc');
            $table->dropConstrainedForeignId('quan_ly_mo_lai_id');
            $table->dropColumn('mo_lai_luc');
            $table->dropColumn('ly_do_tu_choi');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE bao_tri MODIFY trang_thai ENUM('moi','dang_xu_ly','da_sua') NOT NULL DEFAULT 'moi'");
        }
    }
};

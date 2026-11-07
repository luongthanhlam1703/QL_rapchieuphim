<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suat_chieu', function (Blueprint $table) {
            $table->string('dinh_dang', 30)->default('2D')->after('gia_ve_goc');
            $table->string('ngon_ngu_hien_thi', 100)->default('Phụ đề Việt')->after('dinh_dang');
            $table->string('ghi_chu', 255)->nullable()->after('ngon_ngu_hien_thi');
        });
    }

    public function down(): void
    {
        Schema::table('suat_chieu', function (Blueprint $table) {
            $table->dropColumn(['dinh_dang', 'ngon_ngu_hien_thi', 'ghi_chu']);
        });
    }
};

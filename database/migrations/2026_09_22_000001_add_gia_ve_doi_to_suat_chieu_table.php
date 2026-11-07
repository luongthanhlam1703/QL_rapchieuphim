<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suat_chieu', function (Blueprint $table) {
            $table->decimal('gia_ve_doi', 10, 0)->nullable()->after('gia_ve_goc');
        });

        DB::table('suat_chieu')->update([
            'gia_ve_doi' => DB::raw('gia_ve_goc * 2'),
        ]);
    }

    public function down(): void
    {
        Schema::table('suat_chieu', function (Blueprint $table) {
            $table->dropColumn('gia_ve_doi');
        });
    }
};

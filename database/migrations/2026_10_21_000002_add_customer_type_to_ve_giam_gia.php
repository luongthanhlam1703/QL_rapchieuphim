<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve_giam_gia', function (Blueprint $table): void {
            $table->string('doi_tuong', 30)->default('tat_ca');
        });
        DB::table('ve_giam_gia')->whereNotNull('hang_khach_hang_id')->update(['doi_tuong' => 'hang_thanh_vien']);
    }

    public function down(): void
    {
        Schema::table('ve_giam_gia', fn (Blueprint $table) => $table->dropColumn('doi_tuong'));
    }
};

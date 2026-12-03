<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phim', function (Blueprint $table) {
            $table->boolean('an_khoi_danh_muc')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('phim', function (Blueprint $table) {
            $table->dropColumn('an_khoi_danh_muc');
        });
    }
};

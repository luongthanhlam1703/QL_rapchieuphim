<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phong_chieu', function (Blueprint $table): void {
            $table->json('so_do_ghe')->nullable()->after('suc_chua');
        });
    }

    public function down(): void
    {
        Schema::table('phong_chieu', function (Blueprint $table): void {
            $table->dropColumn('so_do_ghe');
        });
    }
};

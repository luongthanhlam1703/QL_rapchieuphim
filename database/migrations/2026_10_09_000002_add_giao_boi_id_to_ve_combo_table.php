<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve_combo', function (Blueprint $table): void {
            $table->foreignId('giao_boi_id')
                ->nullable()
                ->after('thoi_gian_giao')
                ->constrained('nhan_vien')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ve_combo', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('giao_boi_id');
        });
    }
};

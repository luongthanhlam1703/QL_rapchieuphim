<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bao_tri', function (Blueprint $table): void {
            $table->foreignId('nhan_vien_xu_ly_id')
                ->nullable()
                ->after('nhan_vien_bao_id')
                ->constrained('nhan_vien')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bao_tri', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('nhan_vien_xu_ly_id');
        });
    }
};

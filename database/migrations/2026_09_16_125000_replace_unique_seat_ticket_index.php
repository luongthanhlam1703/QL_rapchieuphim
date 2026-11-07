<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->index('suat_chieu_id', 've_suat_chieu_id_index');
            $table->index('ghe_id', 've_ghe_id_index');
        });

        Schema::table('ve', function (Blueprint $table): void {
            $table->dropUnique('ve_suat_chieu_id_ghe_id_unique');
            $table->index(['suat_chieu_id', 'ghe_id'], 've_suat_chieu_id_ghe_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropIndex('ve_suat_chieu_id_ghe_id_index');
            $table->unique(['suat_chieu_id', 'ghe_id']);
        });

        Schema::table('ve', function (Blueprint $table): void {
            $table->dropIndex('ve_suat_chieu_id_index');
            $table->dropIndex('ve_ghe_id_index');
        });
    }
};

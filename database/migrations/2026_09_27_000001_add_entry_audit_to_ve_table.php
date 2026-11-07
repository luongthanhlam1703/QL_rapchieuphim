<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dateTime('soat_luc')->nullable()->after('da_soat_ve');
            $table->string('soat_boi')->nullable()->after('soat_luc');
            $table->index('soat_luc');
        });
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropIndex(['soat_luc']);
            $table->dropColumn(['soat_luc', 'soat_boi']);
        });
    }
};

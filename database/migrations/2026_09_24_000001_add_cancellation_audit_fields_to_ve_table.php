<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->string('ly_do_huy', 500)->nullable()->after('da_soat_ve');
            $table->string('huy_boi')->nullable()->after('ly_do_huy');
            $table->dateTime('huy_luc')->nullable()->after('huy_boi');
        });
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table): void {
            $table->dropColumn(['ly_do_huy', 'huy_boi', 'huy_luc']);
        });
    }
};

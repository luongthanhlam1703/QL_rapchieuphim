<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve_combo', function (Blueprint $table) {
            $table->boolean('da_giao')->default(false)->after('don_gia');
            $table->timestamp('thoi_gian_giao')->nullable()->after('da_giao');
        });
    }

    public function down(): void
    {
        Schema::table('ve_combo', function (Blueprint $table) {
            $table->dropColumn(['da_giao', 'thoi_gian_giao']);
        });
    }
};

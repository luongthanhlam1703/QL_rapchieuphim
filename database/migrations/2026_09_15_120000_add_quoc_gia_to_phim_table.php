<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phim', function (Blueprint $table) {
            if (! Schema::hasColumn('phim', 'quoc_gia')) {
                $table->string('quoc_gia')->nullable()->after('the_loai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('phim', function (Blueprint $table) {
            if (Schema::hasColumn('phim', 'quoc_gia')) {
                $table->dropColumn('quoc_gia');
            }
        });
    }
};

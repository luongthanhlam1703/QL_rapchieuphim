<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve', function (Blueprint $table) {
            $table->foreignId('phieu_hoan_tien_nhom_id')->nullable()->constrained('phieu_hoan_tien')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ve', function (Blueprint $table) {
            $table->dropConstrainedForeignId('phieu_hoan_tien_nhom_id');
        });
    }
};

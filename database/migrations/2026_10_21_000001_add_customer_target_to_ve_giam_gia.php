<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ve_giam_gia', function (Blueprint $table): void {
            $table->foreignId('hang_khach_hang_id')->nullable()
                ->constrained('hang_khach_hang')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ve_giam_gia', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('hang_khach_hang_id');
        });
    }
};

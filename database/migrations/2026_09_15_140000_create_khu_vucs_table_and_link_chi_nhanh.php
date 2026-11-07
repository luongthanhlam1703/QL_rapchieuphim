<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khu_vuc', function (Blueprint $table) {
            $table->id();
            $table->string('ten_khu_vuc')->unique();
            $table->string('slug')->unique();
            $table->text('mo_ta')->nullable();
            $table->boolean('trang_thai')->default(true);
            $table->timestamps();
        });

        Schema::table('chi_nhanh', function (Blueprint $table) {
            $table->foreignId('khu_vuc_id')
                ->nullable()
                ->after('id')
                ->constrained('khu_vuc')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chi_nhanh', function (Blueprint $table) {
            $table->dropConstrainedForeignId('khu_vuc_id');
        });

        Schema::dropIfExists('khu_vuc');
    }
};

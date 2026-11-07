<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phim_xem_sau', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('phim_id')->constrained('phim')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'phim_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phim_xem_sau');
    }
};

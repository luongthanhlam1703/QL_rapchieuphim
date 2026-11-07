<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('combo_dich_vu', function (Blueprint $table) {
            $table->id();
            $table->string('ten_combo');
            $table->text('mo_ta')->nullable();
            $table->decimal('gia', 10, 0);
            $table->string('hinh_anh')->nullable();
            $table->boolean('con_ban')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_dich_vu');
    }
};
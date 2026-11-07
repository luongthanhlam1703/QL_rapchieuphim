<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ve_combo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ve_id')->constrained('ve')->onDelete('cascade');
            $table->foreignId('combo_dich_vu_id')->constrained('combo_dich_vu')->onDelete('cascade');
            $table->integer('so_luong')->default(1);
            $table->decimal('don_gia', 10, 0); // giá tại thời điểm mua
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ve_combo');
    }
};
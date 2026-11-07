<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('ten_tag');
            $table->string('slug')->unique();
            $table->enum('loai', ['the_loai', 'ngon_ngu', 'khac'])->default('khac');
            $table->timestamps();
        });

        Schema::create('phim_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phim_id')->constrained('phim')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['phim_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phim_tag');
        Schema::dropIfExists('tags');
    }
};

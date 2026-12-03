<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_links', function (Blueprint $table) {
            $table->string('account_holder_name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bank_links', function (Blueprint $table) {
            $table->dropColumn('account_holder_name');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where(function ($query): void {
                $query->whereNull('name')->orWhere('name', '');
            })
            ->whereNotNull('username')
            ->update([
                'name' => DB::raw('username'),
            ]);
    }

    public function down(): void
    {
        //
    }
};

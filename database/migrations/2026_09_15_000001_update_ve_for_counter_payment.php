<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE ve MODIFY user_id BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE ve MODIFY trang_thai ENUM('cho_thanh_toan', 'da_thanh_toan', 'da_huy') NOT NULL DEFAULT 'da_thanh_toan'");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE ve MODIFY trang_thai ENUM('da_thanh_toan', 'da_huy') NOT NULL DEFAULT 'da_thanh_toan'");
        DB::statement("ALTER TABLE ve MODIFY user_id BIGINT UNSIGNED NOT NULL");
    }
};

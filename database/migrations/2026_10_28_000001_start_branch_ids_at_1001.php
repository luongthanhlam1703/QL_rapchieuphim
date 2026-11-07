<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            // InnoDB preserves a higher existing sequence; new databases begin at 1001.
            DB::statement('ALTER TABLE chi_nhanh AUTO_INCREMENT = 1001');
        }
    }

    public function down(): void
    {
        // Allocated identifiers must never be reused during a schema rollback.
    }
};

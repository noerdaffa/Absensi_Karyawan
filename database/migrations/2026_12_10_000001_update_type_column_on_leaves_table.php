<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE leaves MODIFY COLUMN type VARCHAR(30) NOT NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE leaves MODIFY COLUMN type ENUM('izin', 'sakit', 'cuti') NOT NULL");
        }
    }
};

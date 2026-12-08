<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Same MariaDB quirk as 2026_10_01_000008 (checkpoint_reports): before
     * 10.10 the first NOT NULL timestamp column gets "ON UPDATE
     * CURRENT_TIMESTAMP", so clearing a bus problem would change when it was
     * reported. Define the column explicitly. Found by MariaDbTest on XAMPP.
     */
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE bus_problems MODIFY reported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
    }

    public function down(): void
    {
        // Nothing to undo: the old behaviour was a database quirk, not a design.
    }
};

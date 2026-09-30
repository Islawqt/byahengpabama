<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * MariaDB before 10.10 (XAMPP ships 10.4) silently gives the first
     * NOT NULL timestamp column "ON UPDATE CURRENT_TIMESTAMP", which would
     * rewrite a report's time whenever the row changed. Define it explicitly.
     */
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE checkpoint_reports MODIFY reported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }
    }

    public function down(): void
    {
        // Nothing to undo: the old behaviour was a database quirk, not a design.
    }
};

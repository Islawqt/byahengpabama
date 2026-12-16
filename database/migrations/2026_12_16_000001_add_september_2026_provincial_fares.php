<?php

use App\Support\ProvincialFares;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the LTFRB provincial fares in force from September 28, 2026 for every
 * bus class (rounded to the nearest 25 centavos). Older schedules stay as
 * history; a class that already has a schedule on that date is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (ProvincialFares::rows() as $row) {
            $exists = DB::table('fare_schedules')
                ->where('bus_class', $row['bus_class'])
                ->whereDate('effective_date', $row['effective_date'])
                ->exists();
            if (! $exists) {
                DB::table('fare_schedules')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        foreach (ProvincialFares::rows() as $row) {
            DB::table('fare_schedules')
                ->where('bus_class', $row['bus_class'])
                ->whereDate('effective_date', $row['effective_date'])
                ->where('source_reference', $row['source_reference'])
                ->delete();
        }
    }
};

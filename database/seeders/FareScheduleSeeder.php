<?php

namespace Database\Seeders;

use App\Enums\BusClass;
use App\Enums\FareRounding;
use App\Models\FareSchedule;
use Illuminate\Database\Seeder;

/**
 * Reference data: the ordinary and aircon fares in force. Only added if missing.
 */
class FareScheduleSeeder extends Seeder
{
    public function run(): void
    {
        FareSchedule::firstOrCreate(
            ['bus_class' => BusClass::Ordinary, 'effective_date' => '2026-03-19'],
            [
                'base_fare' => 12.00,
                'base_km' => 5,
                'rate_per_succeeding_km' => 2.20,
                'discount_rate' => 0.20,
                'rounding' => FareRounding::None,
                'source_reference' => 'LTFRB provincial fare adjustment, eff. 19 Mar 2026 — VERIFY MC no.',
            ],
        );

        // Regular aircon: ₱12.25 for the first 5 km and ₱2.45 a km after, from the
        // LTFRB provincial fare matrix released 15 Mar 2026 (as reported by SunStar).
        // Check against Pabama's posted matrix; admins can change it under Fares.
        FareSchedule::firstOrCreate(
            ['bus_class' => BusClass::Aircon, 'effective_date' => '2026-03-19'],
            [
                'base_fare' => 12.25,
                'base_km' => 5,
                'rate_per_succeeding_km' => 2.45,
                'discount_rate' => 0.20,
                'rounding' => FareRounding::None,
                'source_reference' => 'LTFRB provincial fare matrix (regular aircon), released 15 Mar 2026 — VERIFY MC no. and Pabama\'s posted matrix',
            ],
        );

        // In force from Sept 28, 2026 for every class (also added on live sites by
        // the 2026_12_16 migration).
        foreach (\App\Support\ProvincialFares::rows() as $row) {
            FareSchedule::firstOrCreate(
                ['bus_class' => $row['bus_class'], 'effective_date' => $row['effective_date']],
                $row,
            );
        }
    }
}

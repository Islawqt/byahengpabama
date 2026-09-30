<?php

namespace Database\Seeders;

use App\Enums\BusClass;
use App\Enums\FareRounding;
use App\Models\FareSchedule;
use Illuminate\Database\Seeder;

/**
 * Reference data: the ordinary-bus fare in force. Only added if missing.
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
    }
}

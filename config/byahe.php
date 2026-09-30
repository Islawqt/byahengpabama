<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fares
    |--------------------------------------------------------------------------
    |
    | LTFRB-based provincial bus fare: a per-kilometre rate with a minimum
    | fare. The discount applies to students, senior citizens and PWDs.
    |
    */

    'fare_per_km' => (float) env('BYAHE_FARE_PER_KM', 2.45),

    'minimum_fare' => (float) env('BYAHE_MINIMUM_FARE', 12),

    'discount_rate' => (float) env('BYAHE_DISCOUNT_RATE', 0.20),

    /*
    |--------------------------------------------------------------------------
    | Arrival estimates
    |--------------------------------------------------------------------------
    |
    | ETAs are distance divided by an assumed average speed. Reports older
    | than the stale limit are ignored, since the bus has likely moved on.
    |
    */

    'average_speed_kph' => (float) env('BYAHE_AVERAGE_SPEED_KPH', 40),

    'incoming_within_minutes' => 15,

    // A bus reported at the passenger's own stop longer ago than this is
    // assumed to have already left it.
    'dwell_minutes' => 5,

    'stale_after_minutes' => (int) env('BYAHE_STALE_AFTER_MINUTES', 240),

    // A second tap for the same bus at the same checkpoint within this window
    // is treated as a duplicate and not saved again.
    'duplicate_report_minutes' => 5,

];

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Where each stop is on the map, for "Use my location". Filled in for the
// Pabama stops from Google Maps (the terminals' pins, Nov 2026); the admin can
// correct them under Routes › Checkpoints.
return new class extends Migration
{
    private const PINS = [
        'CDO' => [8.48879, 124.65769],   // Agora Bus Terminal (Pabama Tours)
        'MFT' => [8.36629, 124.86497],   // Manolo Fortich Bus Terminal
        'MLY' => [8.14805, 125.13317],   // Malaybalay City Bus Terminal
        'VLC' => [7.93090, 125.09817],   // Valencia Integrated Terminal
        'MRG' => [7.75984, 125.00224],   // Maramag Integrated Bus Terminal
        'DCR' => [7.68062, 124.99148],   // Don Carlos Bus Terminal
        'KBW' => [7.57087, 124.98662],   // Kibawe Bus Terminal
    ];

    public function up(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->decimal('latitude', 9, 6)->nullable()->after('location');
            $table->decimal('longitude', 9, 6)->nullable()->after('latitude');
        });

        foreach (self::PINS as $code => [$lat, $lng]) {
            DB::table('checkpoints')->where('code', $code)->whereNull('latitude')
                ->update(['latitude' => $lat, 'longitude' => $lng]);
        }
    }

    public function down(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};

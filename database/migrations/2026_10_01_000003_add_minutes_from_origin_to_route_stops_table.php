<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional scheduled travel time from the route's origin. When set for
     * both stops, ETAs use it instead of distance ÷ average speed.
     */
    public function up(): void
    {
        Schema::table('route_stops', function (Blueprint $table) {
            $table->unsignedSmallInteger('minutes_from_origin')->nullable()->after('km_from_origin');
        });
    }

    public function down(): void
    {
        Schema::table('route_stops', function (Blueprint $table) {
            $table->dropColumn('minutes_from_origin');
        });
    }
};

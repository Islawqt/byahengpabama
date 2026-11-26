<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The road each route follows, for the passenger map: a list of [lat, lng]
// points fetched once from OpenStreetMap routing when the admin clicks
// "Refresh road line" (never on a passenger's page load).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_routes', function (Blueprint $table) {
            $table->json('road_line')->nullable()->after('name');
            $table->timestamp('road_line_updated_at')->nullable()->after('road_line');
        });
    }

    public function down(): void
    {
        Schema::table('bus_routes', function (Blueprint $table) {
            $table->dropColumn(['road_line', 'road_line_updated_at']);
        });
    }
};

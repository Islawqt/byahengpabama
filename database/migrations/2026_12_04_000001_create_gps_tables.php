<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Live GPS (proposal "Plan B"): devices that send a bus's location while it
 * is on a trip, and the locations they sent. Checkpoint reports stay as the
 * fallback when a bus has no fresh GPS fix.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gps_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->foreignId('bus_id')->nullable()->constrained()->nullOnDelete();
            // Only a hash of the device key is kept; the key is shown once.
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bus_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gps_device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bus_route_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->decimal('speed_kph', 5, 1)->nullable();
            // Where the fix lands on the route, in km from the route's start.
            $table->decimal('km_along', 7, 2)->nullable();
            // Set on the last fix of a trip ("End trip" on the tracker).
            $table->boolean('trip_ended')->default(false);
            $table->timestamp('recorded_at');
            $table->timestamp('created_at')->nullable();
            $table->index(['bus_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_locations');
        Schema::dropIfExists('gps_devices');
    }
};

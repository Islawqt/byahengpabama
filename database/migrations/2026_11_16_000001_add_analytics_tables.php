<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Analytics: anonymous passenger lookups, and how often each bulletin was opened.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Only the trip that was looked up and when. No name, IP address or device.
        Schema::create('passenger_lookups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stop_id')->constrained('checkpoints')->cascadeOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained('checkpoints')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0)->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('view_count');
        });

        Schema::dropIfExists('passenger_lookups');
    }
};

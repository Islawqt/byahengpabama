<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waiting sheds: stops where passengers wait but no Line Inspector reports.
 * Buses pass them between two checkpoints; their times are estimated from
 * the road (km and minutes from the start), like any stop.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->boolean('is_shed')->default(false)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->dropColumn('is_shed');
        });
    }
};

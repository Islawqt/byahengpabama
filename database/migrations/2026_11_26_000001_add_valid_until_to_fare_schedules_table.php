<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// LTFRB fare guides carry an end date ("valid until Dec. 31, 2026"); the admin
// records it so the Fares page can show it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fare_schedules', function (Blueprint $table) {
            $table->date('valid_until')->nullable()->after('effective_date');
        });
    }

    public function down(): void
    {
        Schema::table('fare_schedules', function (Blueprint $table) {
            $table->dropColumn('valid_until');
        });
    }
};

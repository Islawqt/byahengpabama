<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Passengers type the bus number. It is kept as typed (they may misremember,
 * or the bus may not be in the system); bus_id is filled only when it matches.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_item_reports', function (Blueprint $table) {
            $table->string('bus_number', 20)->nullable()->after('bus_id');
        });

        // Reports that already picked a bus keep its number too.
        foreach (DB::table('lost_item_reports')->whereNotNull('bus_id')->get(['id', 'bus_id']) as $row) {
            DB::table('lost_item_reports')->where('id', $row->id)
                ->update(['bus_number' => DB::table('buses')->where('id', $row->bus_id)->value('number')]);
        }
    }

    public function down(): void
    {
        Schema::table('lost_item_reports', function (Blueprint $table) {
            $table->dropColumn('bus_number');
        });
    }
};

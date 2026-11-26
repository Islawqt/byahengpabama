<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A report that looked wrong (bus already past this stop, or faster than the
// road allows) and was sent anyway, for an admin to keep or void.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkpoint_reports', function (Blueprint $table) {
            $table->string('flag', 160)->nullable()->after('reported_at');
        });
    }

    public function down(): void
    {
        Schema::table('checkpoint_reports', function (Blueprint $table) {
            $table->dropColumn('flag');
        });
    }
};

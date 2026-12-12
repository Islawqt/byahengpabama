<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Passengers can now leave a phone number or an email, so `phone` becomes
 * `contact` (like complaints.contact). Saved numbers are copied over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lost_item_reports', function (Blueprint $table) {
            $table->string('contact', 120)->nullable()->after('description');
        });
        DB::table('lost_item_reports')->update(['contact' => DB::raw('phone')]);
        Schema::table('lost_item_reports', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }

    public function down(): void
    {
        Schema::table('lost_item_reports', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('description');
        });
        DB::table('lost_item_reports')->where('contact', 'not like', '%@%')->update(['phone' => DB::raw('contact')]);
        Schema::table('lost_item_reports', function (Blueprint $table) {
            $table->dropColumn('contact');
        });
    }
};

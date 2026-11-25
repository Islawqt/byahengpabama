<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Local emergency numbers for the town of each stop (police, rescue, fire,
// hospital), shown by Kuya Kondi when a passenger reports an accident. Left
// empty until an admin enters numbers confirmed with the town; 911 and the
// Red Cross 143 are always shown.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->json('hotlines')->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->dropColumn('hotlines');
        });
    }
};

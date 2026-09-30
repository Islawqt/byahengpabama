<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bus class decides which fare schedule applies (ordinary or aircon).
     */
    public function up(): void
    {
        Schema::table('buses', function (Blueprint $table) {
            $table->string('class', 20)->default('ordinary')->after('plate_number')->index();
        });
    }

    public function down(): void
    {
        Schema::table('buses', function (Blueprint $table) {
            $table->dropIndex(['class']);
            $table->dropColumn('class');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// An optional Bisaya version of each announcement, like the Tagalog one.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('title_ceb', 150)->nullable()->after('title_fil');
            $table->text('body_ceb')->nullable()->after('body_fil');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['title_ceb', 'body_ceb']);
        });
    }
};

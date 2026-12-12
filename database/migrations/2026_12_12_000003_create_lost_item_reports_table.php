<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Items passengers report lost on a bus. Each gets a ticket (LF-…) they can
 * check with Ally. Reports are deleted 90 days after they are sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lost_item_reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket', 20)->unique();
            $table->string('item', 20); // bag | phone | wallet | umbrella | other
            $table->foreignId('bus_route_id')->constrained()->restrictOnDelete();
            $table->string('time_of_day', 10); // morning | afternoon | evening
            $table->foreignId('bus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 500);
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('looking')->index(); // looking | found | claimed
            $table->string('locale', 5)->default('en');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lost_item_reports');
    }
};

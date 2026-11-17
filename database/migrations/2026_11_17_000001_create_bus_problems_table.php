<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A bus that stopped on the road (breakdown, flat tire, ...), as marked by a
 * Line Inspector or an admin. It is open until the bus is reported at a
 * checkpoint again or an admin clears it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_problems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20); // breakdown | flat_tire | other
            $table->foreignId('checkpoint_id')->nullable()->constrained()->nullOnDelete(); // where the reporter was posted
            $table->timestamp('reported_at');
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolved_by', 20)->nullable(); // report | admin
            $table->timestamps();

            $table->index(['bus_id', 'resolved_at']);
            $table->index('reported_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bus_problems');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * LTFRB fare rules per bus class. The schedule in force is the latest
     * one whose effective_date has arrived; older rows are kept as history.
     */
    public function up(): void
    {
        Schema::create('fare_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('bus_class', 20);
            $table->decimal('base_fare', 8, 2);
            $table->decimal('base_km', 5, 1)->default(5);
            $table->decimal('rate_per_succeeding_km', 6, 2);
            $table->decimal('discount_rate', 4, 3)->default(0.2);
            $table->string('rounding', 10)->default('none');
            $table->string('source_reference', 255);
            $table->date('effective_date');
            $table->string('official_pdf_url', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['bus_class', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fare_schedules');
    }
};

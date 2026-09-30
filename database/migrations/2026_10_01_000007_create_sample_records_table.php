<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remembers which rows `php artisan sample:load` created, so
     * `sample:clear` removes exactly those and nothing real.
     */
    public function up(): void
    {
        Schema::create('sample_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_type', 50);
            $table->unsignedBigInteger('record_id');
            $table->timestamp('created_at')->nullable();

            $table->unique(['record_type', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_records');
    }
};

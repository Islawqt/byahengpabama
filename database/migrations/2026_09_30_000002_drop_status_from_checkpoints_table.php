<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A checkpoint is a place on the road; whether a bus is there is tracked
     * by checkpoint_reports, so the checkpoint itself has no status.
     */
    public function up(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checkpoints', function (Blueprint $table) {
            $table->enum('status', ['inactive', 'active', 'pending'])
                ->default('inactive');
        });
    }
};

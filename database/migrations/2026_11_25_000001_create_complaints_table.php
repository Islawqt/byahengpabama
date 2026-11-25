<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('ticket', 20)->unique();
            $table->string('category', 30);
            $table->string('bus_number', 20)->nullable();
            $table->string('when', 60)->nullable();
            $table->text('details');
            $table->string('contact', 120)->nullable();
            $table->string('status', 20)->default('new');
            $table->text('admin_note')->nullable();
            $table->string('locale', 5)->default('en');
            $table->timestamps();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};

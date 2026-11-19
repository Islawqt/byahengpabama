<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Announcement categories the admin can add to (Lost and Found, Advisory,
 * ...). Posts keep the category's name, so renaming one is not allowed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->string('name_fil', 40)->nullable();
            $table->string('tone', 10)->default('neutral'); // badge colour
            $table->string('icon', 20)->default('info');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_categories');
    }
};

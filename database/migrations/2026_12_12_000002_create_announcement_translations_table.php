<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Tagalog and Bisaya versions of a post move out of repeated columns
 * (title_fil, title_ceb, body_fil, body_ceb) into their own table: one row per
 * post per language. English stays on the post itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title', 150)->nullable();
            $table->text('body')->nullable();
            $table->timestamps();
            $table->unique(['announcement_id', 'locale']);
        });

        foreach (DB::table('announcements')->get(['id', 'title_fil', 'body_fil', 'title_ceb', 'body_ceb']) as $post) {
            foreach (['fil', 'ceb'] as $locale) {
                $title = $post->{'title_'.$locale};
                $body = $post->{'body_'.$locale};
                if (filled($title) || filled($body)) {
                    DB::table('announcement_translations')->insert([
                        'announcement_id' => $post->id, 'locale' => $locale,
                        'title' => $title, 'body' => $body,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn(['title_fil', 'title_ceb', 'body_fil', 'body_ceb']);
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('title_fil', 150)->nullable()->after('title');
            $table->string('title_ceb', 150)->nullable()->after('title_fil');
            $table->text('body_fil')->nullable()->after('body');
            $table->text('body_ceb')->nullable()->after('body_fil');
        });

        foreach (DB::table('announcement_translations')->get() as $row) {
            DB::table('announcements')->where('id', $row->announcement_id)
                ->update(['title_'.$row->locale => $row->title, 'body_'.$row->locale => $row->body]);
        }

        Schema::dropIfExists('announcement_translations');
    }
};

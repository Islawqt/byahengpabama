<?php

use App\Models\AnnouncementCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Posts used to keep their category's *name* as text. Now they point to the
 * category row with a real foreign key (ERD: one category, many posts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('announcement_category_id')->nullable()->after('body')
                ->constrained('announcement_categories')->restrictOnDelete();
        });

        // The built-in categories must exist as rows now that posts point to them.
        $hasDefault = DB::table('announcement_categories')->where('is_default', true)->exists();
        foreach (AnnouncementCategory::BUILT_IN as $category) {
            if (! DB::table('announcement_categories')->where('name', $category['name'])->exists()) {
                DB::table('announcement_categories')->insert([
                    ...$category,
                    'is_default' => $category['is_default'] && ! $hasDefault,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // Any name a post uses that isn't a category yet becomes one, so no post loses its category.
        $known = DB::table('announcement_categories')->pluck('id', 'name');
        foreach (DB::table('announcements')->distinct()->pluck('category') as $name) {
            if ($name === null || isset($known[$name])) {
                continue;
            }
            $known[$name] = DB::table('announcement_categories')->insertGetId([
                'name' => $name, 'tone' => 'neutral', 'icon' => 'info', 'is_default' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ($known as $name => $id) {
            DB::table('announcements')->where('category', $name)->update(['announcement_category_id' => $id]);
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });

        AnnouncementCategory::flush();
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('category', 20)->nullable()->after('body')->index();
        });

        foreach (DB::table('announcement_categories')->pluck('name', 'id') as $id => $name) {
            DB::table('announcements')->where('announcement_category_id', $id)->update(['category' => $name]);
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('announcement_category_id');
        });
    }
};

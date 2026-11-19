<?php

namespace Database\Seeders;

use App\Models\AnnouncementCategory;
use Illuminate\Database\Seeder;

/**
 * Reference data: the built-in announcement categories. Only added if
 * missing; an admin's own categories and changes are kept.
 */
class AnnouncementCategorySeeder extends Seeder
{
    public function run(): void
    {
        $hasDefault = AnnouncementCategory::where('is_default', true)->exists();

        foreach (AnnouncementCategory::BUILT_IN as $category) {
            AnnouncementCategory::firstOrCreate(['name' => $category['name']], [
                ...$category,
                'is_default' => $category['is_default'] && ! $hasDefault,
            ]);
        }
    }
}

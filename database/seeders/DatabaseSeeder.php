<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Reference data only: the route, checkpoints, distances and fare.
     * No accounts, buses, reports or posts: setup asks for the first admin,
     * and `php artisan sample:load` adds rehearsal data on request.
     */
    public function run(): void
    {
        $this->call([
            CorridorSeeder::class,
            FareScheduleSeeder::class,
            AnnouncementCategorySeeder::class,
        ]);
    }
}

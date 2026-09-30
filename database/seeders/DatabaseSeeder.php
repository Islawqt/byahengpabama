<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CorridorSeeder::class);

        // Demo accounts and buses only belong on a local demo machine.
        if (app()->isLocal()) {
            $this->call(DemoSeeder::class);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\BusRoute;
use App\Models\Checkpoint;
use Illuminate\Database\Seeder;

/**
 * Reference data: the CDO ↔ Kibawe corridor, its checkpoints and the two
 * directions of travel. Safe to run again: it only adds what is missing and
 * never changes anything an admin has edited.
 */
class CorridorSeeder extends Seeder
{
    /**
     * Checkpoints in southbound order with their km from CDO Agora Terminal.
     * VERIFY: Manolo Fortich, Malaybalay and Valencia match the old fare
     * matrix; the rest are approximate road distances. Replace them with
     * Pabama's official matrix (admins can also edit km under Routes & Fares).
     */
    public const CHECKPOINTS = [
        ['code' => 'CDO', 'name' => 'CDO Agora Terminal', 'location' => 'Cagayan de Oro City', 'km' => 0],
        ['code' => 'MFT', 'name' => 'Manolo Fortich', 'location' => 'Manolo Fortich, Bukidnon', 'km' => 28],
        ['code' => 'MLY', 'name' => 'Malaybalay', 'location' => 'Malaybalay City, Bukidnon', 'km' => 92],
        ['code' => 'VLC', 'name' => 'Valencia', 'location' => 'Valencia City, Bukidnon', 'km' => 108],
        ['code' => 'MRG', 'name' => 'Maramag', 'location' => 'Maramag, Bukidnon', 'km' => 131],
        ['code' => 'DCR', 'name' => 'Don Carlos', 'location' => 'Don Carlos, Bukidnon', 'km' => 150],
        ['code' => 'KBW', 'name' => 'Kibawe', 'location' => 'Kibawe, Bukidnon', 'km' => 178],
    ];

    public function run(): void
    {
        $checkpoints = collect(self::CHECKPOINTS)->map(fn (array $row) => [
            'model' => Checkpoint::firstOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name'], 'location' => $row['location']],
            ),
            'km' => $row['km'],
        ]);

        $total = $checkpoints->last()['km'];

        $this->seedRoute('CDO Agora Terminal → Kibawe', $checkpoints, fn ($km) => $km);
        $this->seedRoute('Kibawe → CDO Agora Terminal', $checkpoints->reverse()->values(), fn ($km) => $total - $km);
    }

    private function seedRoute(string $name, $checkpoints, callable $kmFromOrigin): void
    {
        if (BusRoute::where('name', $name)->exists()) {
            return;
        }

        $route = BusRoute::create(['name' => $name]);

        $route->checkpoints()->sync(
            $checkpoints->mapWithKeys(fn (array $row, int $index) => [
                $row['model']->id => [
                    'sequence' => $index + 1,
                    'km_from_origin' => $kmFromOrigin($row['km']),
                ],
            ])->all()
        );
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample accounts, buses and recent checkpoint reports for demonstrations.
 * Every demo account uses the password "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->user('Pabama Admin', 'admin@byahengpabama.test', Role::Admin);
        $canete = $this->user('Jose Cañete', 'jcanete@byahengpabama.test', Role::Inspector);
        $domingo = $this->user('Rosa Domingo', 'rdomingo@byahengpabama.test', Role::Inspector);
        $villaflor = $this->user('Mario Villaflor', 'mvillaflor@byahengpabama.test', Role::Inspector);

        $buses = collect([
            ['number' => '07', 'plate_number' => 'KVD 4107'],
            ['number' => '14', 'plate_number' => 'KVD 4114'],
            ['number' => '22', 'plate_number' => 'KVD 4122'],
            ['number' => '31', 'plate_number' => 'KVD 4131'],
            ['number' => '45', 'plate_number' => 'KVD 4145'],
        ])->mapWithKeys(fn (array $row) => [
            $row['number'] => Bus::updateOrCreate(['number' => $row['number']], $row + ['is_active' => true]),
        ]);

        $southbound = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->firstOrFail();
        $northbound = BusRoute::where('name', 'Kibawe → CDO Agora Terminal')->firstOrFail();

        // Reports are relative to now so the demo looks live right after seeding.
        // Re-run `php artisan migrate:fresh --seed` to refresh them.
        CheckpointReport::query()->delete();

        $this->report($buses['14'], $southbound, 'CDO', $villaflor, 180);
        $this->report($buses['14'], $southbound, 'MFT', $admin, 140);
        $this->report($buses['14'], $southbound, 'MLY', $canete, 6);

        $this->report($buses['07'], $southbound, 'CDO', $villaflor, 200);
        $this->report($buses['07'], $southbound, 'MLY', $canete, 30);
        $this->report($buses['07'], $southbound, 'VLC', $domingo, 2);

        $this->report($buses['22'], $southbound, 'CDO', $villaflor, 14);

        $this->report($buses['31'], $northbound, 'KBW', $admin, 90);
        $this->report($buses['31'], $northbound, 'VLC', $domingo, 20);

        // Bus 45 has no reports yet, to show how an unreported bus looks.
    }

    private function user(string $name, string $email, Role $role): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'role' => $role,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);
    }

    private function report(Bus $bus, BusRoute $route, string $code, User $inspector, int $minutesAgo): void
    {
        CheckpointReport::create([
            'bus_id' => $bus->id,
            'bus_route_id' => $route->id,
            'checkpoint_id' => Checkpoint::where('code', $code)->value('id'),
            'user_id' => $inspector->id,
            'reported_at' => now()->subMinutes($minutesAgo),
        ]);
    }
}

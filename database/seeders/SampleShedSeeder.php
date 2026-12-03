<?php

namespace Database\Seeders;

use App\Models\BusRoute;
use App\Models\Checkpoint;
use Illuminate\Database\Seeder;

/**
 * DEMO ONLY: sample waiting sheds between the checkpoints, so the map and the
 * stop search show what sheds look like. Names and spots are samples, not
 * Pabama's list; the real ones come from the visit (data gathering).
 */
class SampleShedSeeder extends Seeder
{
    /** km from CDO Agora Terminal, and an approximate pin on the highway. */
    public const SHEDS = [
        ['code' => 'S-ALAE', 'name' => 'Alae Waiting Shed', 'location' => 'Alae, Manolo Fortich (sample)', 'km' => 20, 'pin' => [8.4235, 124.8105]],
        ['code' => 'S-SUML', 'name' => 'Sumilao Waiting Shed', 'location' => 'Sumilao, Bukidnon (sample)', 'km' => 50, 'pin' => [8.3290, 124.9310]],
        ['code' => 'S-IMPA', 'name' => 'Impasugong Waiting Shed', 'location' => 'Impasugong, Bukidnon (sample)', 'km' => 70, 'pin' => [8.2980, 124.9880]],
        ['code' => 'S-AGLY', 'name' => 'Aglayan Waiting Shed', 'location' => 'Aglayan, Malaybalay (sample)', 'km' => 98, 'pin' => [8.0700, 125.1300]],
        ['code' => 'S-LMBO', 'name' => 'Lumbo Waiting Shed', 'location' => 'Lumbo, Valencia (sample)', 'km' => 115, 'pin' => [7.8700, 125.0600]],
        ['code' => 'S-CMU', 'name' => 'CMU Gate Waiting Shed', 'location' => 'Musuan, Maramag (sample)', 'km' => 124, 'pin' => [7.8100, 125.0250]],
        ['code' => 'S-DLGN', 'name' => 'Dologon Waiting Shed', 'location' => 'Dologon, Maramag (sample)', 'km' => 138, 'pin' => [7.7250, 124.9990]],
        ['code' => 'S-DGCN', 'name' => 'Dangcagan Waiting Shed', 'location' => 'Dangcagan, Bukidnon (sample)', 'km' => 163, 'pin' => [7.6200, 124.9890]],
    ];

    public function run(): void
    {
        abort_unless(config('app.demo') || app()->runningUnitTests(), 403, 'Sample sheds are for the demo only.');

        $sheds = collect(self::SHEDS)->map(fn (array $s) => $s + ['model' => Checkpoint::updateOrCreate(['code' => $s['code']], [
            'name' => $s['name'], 'location' => $s['location'], 'is_shed' => true,
            'latitude' => $s['pin'][0], 'longitude' => $s['pin'][1],
        ])]);

        foreach (BusRoute::with('checkpoints')->get() as $route) {
            $total = (float) $route->destination()?->pivot->km_from_origin;
            // Which way this route runs: CDO first means km count up from CDO.
            $southbound = $route->origin()?->code === 'CDO';

            $stops = $route->checkpoints->reject(fn ($c) => $c->is_shed)
                ->map(fn ($c) => ['id' => $c->id, 'km' => (float) $c->pivot->km_from_origin, 'minutes' => $c->pivot->minutes_from_origin])
                ->concat($sheds->map(fn ($s) => ['id' => $s['model']->id, 'km' => $southbound ? $s['km'] : $total - $s['km'], 'minutes' => null]))
                ->sortBy('km')->values();

            // New order from scratch (sequence is unique per route, so no in-place renumbering).
            $route->checkpoints()->detach();
            $route->checkpoints()->attach($stops->mapWithKeys(fn ($s, $i) => [$s['id'] => [
                'sequence' => $i + 1, 'km_from_origin' => $s['km'], 'minutes_from_origin' => $s['minutes'],
            ]])->all());
        }
    }
}

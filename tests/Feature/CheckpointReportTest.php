<?php

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use Database\Seeders\CorridorSeeder;

beforeEach(function () {
    $this->seed(CorridorSeeder::class);
    $this->route = BusRoute::where('name', 'CDO Agora Terminal → Kibawe')->first();
    $this->bus = Bus::factory()->create(['number' => '14']);
    $this->inspector = User::factory()->create();
});

function checkpoint(string $code): Checkpoint
{
    return Checkpoint::where('code', $code)->first();
}

test('an inspector can mark a bus at a checkpoint', function () {
    $this->actingAs($this->inspector)->post('/inspector/reports', [
        'bus_id' => $this->bus->id,
        'bus_route_id' => $this->route->id,
        'checkpoint_id' => checkpoint('MLY')->id,
    ])->assertRedirect(route('inspector'))->assertSessionHas('status', 'Bus 14 marked at Malaybalay.');

    $report = CheckpointReport::sole();
    expect($report->user_id)->toBe($this->inspector->id)
        ->and($report->checkpoint->code)->toBe('MLY');

    $this->get('/inspector')->assertSee('Bus 14')->assertSee('Malaybalay');
});

test('a repeat tap for the same bus and checkpoint is not saved twice', function () {
    $data = [
        'bus_id' => $this->bus->id,
        'bus_route_id' => $this->route->id,
        'checkpoint_id' => checkpoint('MLY')->id,
    ];

    $this->actingAs($this->inspector)->post('/inspector/reports', $data);
    $this->actingAs($this->inspector)->post('/inspector/reports', $data)
        ->assertSessionHas('status', 'Bus 14 was already marked at Malaybalay a moment ago.');

    expect(CheckpointReport::count())->toBe(1);
});

test('a checkpoint is required', function () {
    $this->actingAs($this->inspector)->post('/inspector/reports', [
        'bus_id' => $this->bus->id,
        'bus_route_id' => $this->route->id,
    ])->assertSessionHasErrors('checkpoint_id');
});

test('buses out of service cannot be reported', function () {
    $this->bus->update(['is_active' => false]);

    $this->actingAs($this->inspector)->post('/inspector/reports', [
        'bus_id' => $this->bus->id,
        'bus_route_id' => $this->route->id,
        'checkpoint_id' => checkpoint('MLY')->id,
    ])->assertSessionHasErrors('bus_id');
});

test('guests cannot submit reports', function () {
    $this->post('/inspector/reports', [])->assertRedirect('/login');
    expect(CheckpointReport::count())->toBe(0);
});

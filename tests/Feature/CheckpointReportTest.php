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

test('a report that looks wrong is checked first, and flagged if sent anyway', function () {
    // Bus 14 was marked at Maramag (after Valencia) 10 minutes ago, going to Kibawe.
    $this->inspector->checkpointReports()->create(['bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('MRG')->id, 'reported_at' => now()->subMinutes(10)]);
    $data = ['bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('VLC')->id];

    $this->actingAs($this->inspector)->postJson('/inspector/reports', $data)
        ->assertStatus(409)->assertJsonPath('check.bus', 'Bus 14');
    expect(CheckpointReport::count())->toBe(1);

    $this->actingAs($this->inspector)->postJson('/inspector/reports', $data + ['confirmed' => 1])->assertOk();
    expect(CheckpointReport::latest('id')->first()->flag)->toContain('already past Valencia')
        ->and(\App\Models\AuditLog::where('action', 'report.flagged')->exists())->toBeTrue();
});

test('an inspector can undo their own report for two minutes, not later and not someone else\'s', function () {
    $data = ['bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('MLY')->id];
    $id = $this->actingAs($this->inspector)->postJson('/inspector/reports', $data)->assertOk()->json('report.id');

    $other = User::factory()->create();
    $this->actingAs($other)->deleteJson("/inspector/reports/{$id}")->assertForbidden();

    $this->travel(3)->minutes();
    $this->actingAs($this->inspector)->deleteJson("/inspector/reports/{$id}")->assertStatus(422);
    $this->travelBack();

    $this->actingAs($this->inspector)->deleteJson("/inspector/reports/{$id}")->assertOk();
    expect(CheckpointReport::count())->toBe(0);
});

test('a report kept on the phone with no signal is saved with the time Send was pressed', function () {
    $pressed = now()->subMinutes(25)->startOfMinute();
    $this->actingAs($this->inspector)->postJson('/inspector/reports', [
        'bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('MLY')->id,
        'pressed_at' => $pressed->toIso8601String(),
    ])->assertOk();
    expect(CheckpointReport::sole()->reported_at->equalTo($pressed))->toBeTrue();

    // Older than 6 hours: not accepted.
    $this->actingAs($this->inspector)->postJson('/inspector/reports', [
        'bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('VLC')->id,
        'pressed_at' => now()->subHours(7)->toIso8601String(),
    ])->assertStatus(422);
});

test('admins see flagged reports and can keep or void them, which is logged', function () {
    $admin = User::factory()->admin()->create();
    $a = $this->inspector->checkpointReports()->create(['bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('MLY')->id, 'reported_at' => now(), 'flag' => 'Looked wrong.']);
    $b = $this->inspector->checkpointReports()->create(['bus_id' => $this->bus->id, 'bus_route_id' => $this->route->id, 'checkpoint_id' => checkpoint('VLC')->id, 'reported_at' => now(), 'flag' => 'Too fast.']);

    $this->actingAs($admin)->get('/admin')->assertSee('Reports to check')->assertSee('Too fast.');
    $this->actingAs($admin)->patch(route('admin.reports.keep', $a))->assertRedirect();
    $this->actingAs($admin)->delete(route('admin.reports.void', $b))->assertRedirect();

    expect($a->fresh()->flag)->toBeNull()->and($b->fresh())->toBeNull();
    $this->actingAs($admin)->get('/admin/activity')->assertOk()->assertSee('Voided report')->assertSee('Kept flagged report');
});

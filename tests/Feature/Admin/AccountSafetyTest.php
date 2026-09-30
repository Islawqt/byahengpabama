<?php

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\FareSchedule;
use App\Models\User;
use Database\Seeders\CorridorSeeder;

test('the last admin cannot be deleted by any route', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => $admin->delete())->toThrow(LogicException::class);
    expect($admin->fresh())->not->toBeNull();
});

test('an admin can delete another admin while one remains', function () {
    [$a, $b] = User::factory()->admin()->count(2)->create();

    $this->actingAs($a)->delete(route('admin.accounts.destroy', $b))->assertRedirect(route('admin.accounts.index'));

    expect($b->fresh())->toBeNull();
});

test('deleting a user keeps their reports, posts and fare schedules', function () {
    $this->seed(CorridorSeeder::class);
    $admin = User::factory()->admin()->create();
    $inspector = User::factory()->create();
    $other = User::factory()->admin()->create();

    $report = CheckpointReport::create([
        'bus_id' => Bus::factory()->create()->id,
        'bus_route_id' => BusRoute::first()->id,
        'checkpoint_id' => Checkpoint::first()->id,
        'user_id' => $inspector->id,
        'reported_at' => now(),
    ]);
    $post = Announcement::create(['title' => 'x', 'body' => 'y', 'category' => 'Advisory', 'created_by' => $other->id]);
    $fare = FareSchedule::create([
        'bus_class' => 'ordinary', 'base_fare' => 12, 'base_km' => 5, 'rate_per_succeeding_km' => 2.2,
        'source_reference' => 'x', 'effective_date' => '2026-01-01', 'created_by' => $other->id,
    ]);

    $this->actingAs($admin)->delete(route('admin.accounts.destroy', $inspector))->assertRedirect();
    $this->actingAs($admin)->delete(route('admin.accounts.destroy', $other))->assertRedirect();

    expect($report->fresh())->not->toBeNull()->and($report->fresh()->user_id)->toBeNull()
        ->and($post->fresh()->created_by)->toBeNull()
        ->and($fare->fresh()->created_by)->toBeNull();
});

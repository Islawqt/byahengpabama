<?php

use App\Models\Announcement;
use App\Models\AnnouncementCategory;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\Complaint;
use App\Models\FareSchedule;
use App\Models\GpsDevice;
use App\Models\User;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;
use Illuminate\Support\Facades\Route;

/**
 * Every registered route with the given role middleware, with its URL
 * parameters filled from real records.
 *
 * @return list<array{0: string, 1: string}>
 */
function routesWithRole(string $middleware): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array($middleware, $r->gatherMiddleware(), true))
        ->flatMap(fn ($r) => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->map(fn ($m) => [$m, $r->uri()]))
        ->values()
        ->all();
}

function fillUri(string $uri): string
{
    return preg_replace_callback('/\{(\w+)\}/', fn ($m) => match ($m[1]) {
        'user' => User::factory()->create()->id,
        'bus' => Bus::factory()->create()->id,
        'route' => BusRoute::first()->id,
        'checkpoint' => Checkpoint::first()->id,
        'table' => 'days',
        'category' => AnnouncementCategory::firstOrCreate(['name' => 'Test category'])->id,
        'problem' => Bus::factory()->create()->problems()->create(['kind' => 'breakdown', 'reported_at' => now()])->id,
        'fareSchedule' => FareSchedule::first()->id,
        'device' => tap(new GpsDevice(['name' => 'Test phone']), fn ($d) => $d->issueKey() && $d->save())->id,
        'announcement' => Announcement::create(['title' => 't', 'body' => 'b', 'category' => 'Advisory'])->id,
        'complaint' => Complaint::create(['category' => 'other', 'details' => 'Test complaint'])->id,
        'lostItem' => \App\Models\LostItemReport::create(['item' => 'bag', 'bus_route_id' => BusRoute::first()->id, 'time_of_day' => 'morning', 'description' => 'Test bag', 'contact' => '0917 123 4567'])->id,
        'report' => \App\Models\CheckpointReport::create(['bus_id' => Bus::factory()->create()->id, 'bus_route_id' => BusRoute::first()->id, 'checkpoint_id' => Checkpoint::first()->id, 'reported_at' => now()])->id,
        'file' => 'byahengpabama-2026-01-01-0000.sql',
    }, $uri);
}

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
});

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [])->assertNotFound();
});

test('every admin route is closed to guests and inspectors', function () {
    $routes = routesWithRole('role:admin');
    expect(count($routes))->toBeGreaterThan(15);

    foreach ($routes as [$method, $uri]) {
        $url = '/'.ltrim(fillUri($uri), '/');

        auth()->logout();
        $this->call($method, $url)->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->call($method, $url)->assertForbidden();
    }
});

test('every inspector route is closed to guests and open to inspectors and admins', function () {
    $routes = routesWithRole('role:inspector,admin');
    expect($routes)->not->toBeEmpty();

    foreach ($routes as [$method, $uri]) {
        auth()->logout();
        $this->call($method, '/'.$uri)->assertRedirect('/login');
    }

    $this->actingAs(User::factory()->create())->get('/inspector')->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get('/inspector')->assertOk();
});

test('admins can open every admin page', function (string $url) {
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with(['/admin', '/admin/buses', '/admin/routes', '/admin/accounts', '/admin/settings', '/inspector']);

test('dashboard sends each role to its own screen', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertRedirect(route('admin'));
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('inspector'));
});

test('the only admin cannot delete their own account from the profile', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete('/profile', ['password' => 'password'])
        ->assertStatus(405);

    expect($admin->fresh())->not->toBeNull();
});

test('the styleguide is only available in local development', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/styleguide')->assertNotFound();
});

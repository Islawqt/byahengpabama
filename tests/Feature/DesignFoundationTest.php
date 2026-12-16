<?php

use App\Models\Announcement;
use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Models\User;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;
use Illuminate\Support\Facades\Route;

test('the styleguide renders every section with live contrast results', function () {
    $this->get('/styleguide')
        ->assertOk()
        ->assertSee('Design system')
        ->assertSee('--brand-ink')
        ->assertSee('Contrast (WCAG AA)')
        ->assertDontSee('badge-danger">1.', false);
});

test('the styleguide is hidden outside local development', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/styleguide')->assertNotFound();
});

test('the theme is set by an inline script before any stylesheet loads', function () {
    $html = $this->get('/styleguide')->getContent();

    $script = strpos($html, "sessionStorage.getItem('bp-theme')");
    $stylesheet = strpos($html, 'rel="stylesheet"');

    expect($script)->not->toBeFalse()
        ->and($stylesheet)->not->toBeFalse()
        ->and($script)->toBeLessThan($stylesheet);
});

test('pages make no requests to other sites', function () {
    $html = $this->get('/styleguide')->getContent();

    preg_match_all('/(?:src|href)="(https?:\/\/[^"]+)"/', $html, $matches);

    $external = collect($matches[1])->reject(fn ($url) => str_starts_with($url, url('/')));

    expect($external->all())->toBe([]);
});

test('unknown pages show the friendly 404 page', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertSee("We can't find that page")
        ->assertSee('Track a bus');
});

test('inspectors opening an admin page see who they are signed in as', function () {
    $inspector = User::factory()->create(['name' => 'Rosa Domingo']);

    $this->actingAs($inspector)->get('/admin')
        ->assertForbidden()
        ->assertSee("This page isn't for your account")
        ->assertSee('Rosa Domingo (Line Inspector)');
});

test('an expired form shows a page explaining what to do', function () {
    // CSRF checks are off in tests, so raise the same error directly.
    Route::middleware('web')->get('/_expired', fn () => abort(419));

    $this->get('/_expired')
        ->assertStatus(419)
        ->assertSee('This page expired')
        ->assertSee('Log in again');
});

test('the landing page has one hero button, a language menu, a one-tap theme switch and an in-place direction switch', function () {
    $this->seed();
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'class="btn btn-primary btn-lg'))->toBe(1)
        ->and($html)->toContain('data-theme-toggle')
        ->and($html)->toContain('role="switch"')
        ->and($html)->toContain('>Tagalog<')
        ->and($html)->toContain('>Cebuano<')
        ->and($html)->toContain('data-swap="#hero-live"')
        ->and($html)->toContain('class="route-path"');
});

it('shows the bus, the three tiles, How it works and the latest news on the landing page', function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    $route = BusRoute::first();
    $bus = Bus::factory()->create(['number' => '14']);
    CheckpointReport::create([
        'bus_id' => $bus->id, 'bus_route_id' => $route->id,
        'checkpoint_id' => Checkpoint::where('code', 'MLY')->value('id'), 'reported_at' => now()->subMinutes(3),
    ]);
    Announcement::create(['title' => 'Holiday trips', 'body' => 'More buses.', 'category' => 'Holiday', 'published_at' => now()->subHour()]);

    $this->get('/')->assertOk()
        ->assertSee('pabama-bus-800.webp')->assertSee('pabama-road-800.webp')->assertDontSee('stage-dashes')
        ->assertDontSee('data-home-stops', false)->assertSee('How it works')->assertSee('Check the fare')
        ->assertSee('data-highlights', false)->assertSee('Holiday trips');
});

it('gives every public page a link preview', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('property="og:image" content="'.asset('images/og-card.jpg').'"', false)
        ->assertSee('name="twitter:card" content="summary_large_image"', false);

    $this->get(route('passenger'))
        ->assertSee('property="og:title" content="Track a Pabama bus: live arrival times · ByahengPabama"', false);
});

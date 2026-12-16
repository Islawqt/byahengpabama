<?php

use App\Models\Announcement;
use Database\Seeders\CorridorSeeder;

// The Dec 2026 computer Home: new header, one search card, Along the route,
// Highlights (News + Tourism) and a shorter footer. Phones keep their Home.

beforeEach(fn () => $this->seed(CorridorSeeder::class));

it('gives the computer Home the new header and keeps the old one elsewhere', function () {
    $this->get('/')->assertOk()
        ->assertSee('home-header', false)
        ->assertSee('About us')
        ->assertSee('Get the app')
        ->assertSee('href="'.route('app').'"', false);

    $this->get('/fares')->assertOk()->assertDontSee('home-header', false);
});

it('shows one search card with Track a bus, Check fares and Route map', function () {
    $this->get('/')
        ->assertSee('data-home-tabs', false)
        ->assertSeeInOrder(['Track a bus', 'Check fares', 'Route map'])
        ->assertSee('Track my bus')
        ->assertSee('name="from"', false)
        ->assertSee('data-road-start', false);
});

it('links the three Bukidnon tourism pages in a new tab', function () {
    $html = $this->get('/')->getContent();

    foreach (['places-of-interest-2', 'kaamulan-festival', 'how-to-get-here'] as $page) {
        expect($html)->toContain('href="https://bukidnon.gov.ph/'.$page.'/" target="_blank" rel="noopener"');
    }
    // Once as the phone rows, once as the computer slide.
    expect(substr_count($html, 'https://bukidnon.gov.ph/kaamulan-festival/'))->toBe(2);
});

it('shows the three latest posts in the News slide', function () {
    foreach (['First', 'Second', 'Third', 'Fourth'] as $i => $title) {
        Announcement::create(['title' => $title.' trip', 'body' => 'Body.', 'category' => 'Advisory', 'published_at' => now()->subHours(4 - $i)]);
    }

    $this->get('/')->assertSee('data-highlights', false)
        ->assertSee('Fourth trip')->assertSee('Third trip')->assertSee('Second trip');
});

it('puts the footer links on the computer Home', function () {
    $this->get('/')->assertSee('footer-home', false)
        ->assertSee(route('announcements.index'), false)
        ->assertSee(route('padala'), false)
        ->assertSee(route('lost.create'), false)
        ->assertSee(route('privacy'), false);
});

it('greets the passenger and offers Use my location and the bus types Pabama runs in the Track panel', function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    \App\Models\Bus::factory()->create(['number' => '8801', 'class' => \App\Enums\BusClass::Ordinary]);
    \App\Models\Bus::factory()->create(['number' => '8814', 'class' => \App\Enums\BusClass::SuperDeluxe]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('Where are you headed today?')
        ->toContain('data-home-locate')->toContain('data-stops=')
        ->toContain('name="type" value="super_deluxe"')->toContain('name="type" value="ordinary"')
        ->not->toContain('name="type" value="luxury"')        // no Luxury bus, no chip
        ->not->toContain('Service updates')
        ->not->toContain('Northern Mindanao bus guide');
    // Use my location sits beside the label, not inside it.
    expect($html)->not->toMatch('/<label[^>]*>[^<]*<button[^>]*data-home-locate/');
});

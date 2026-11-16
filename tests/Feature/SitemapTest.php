<?php

use App\Models\Announcement;

it('lists the public pages and live announcements in sitemap.xml', function () {
    $live = Announcement::create(['title' => 'Holiday trips', 'body' => 'Extra buses.', 'published_at' => now()->subDay(), 'category' => 'Advisory']);
    $draft = Announcement::create(['title' => 'Draft', 'body' => 'Not yet.', 'published_at' => null, 'category' => 'Advisory']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('welcome').'</loc>', false)
        ->assertSee('<loc>'.route('passenger').'</loc>', false)
        ->assertSee('<loc>'.route('announcements.show', $live).'</loc>', false)
        ->assertDontSee(route('announcements.show', $draft).'</loc>', false)
        ->assertDontSee('/admin', false);
});

it('points robots.txt to the sitemap and keeps staff pages out', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: '.url('/sitemap.xml'))
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /inspector');
});

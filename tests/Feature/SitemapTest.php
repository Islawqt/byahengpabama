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

it('gives Google the site name, logo and a full home page title', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<title>ByahengPabama: Pabama Bus Tracker and Fare Guide</title>', false)
        ->assertSee('"@type": "WebSite"', false)
        ->assertSee('"name": "ByahengPabama"', false)
        ->assertSee('images/icon-512.png', false)
        ->assertSee('rel="icon" href="'.asset('images/icon-192.png').'"', false);
});

it('tells browsers not to offer Google Translate (the site has its own EN/FIL switch)', function () {
    $this->withCookie('locale', 'fil')->get('/')
        ->assertSee('translate="no"', false)
        ->assertSee('<meta name="google" content="notranslate">', false);
});

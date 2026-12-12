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
        ->assertSee('images/icon-v2-512.png', false)
        ->assertSee('rel="icon" href="'.asset('images/icon-v2-192.png').'"', false);
});

it('tells browsers not to offer Google Translate (the site has its own EN/FIL switch)', function () {
    $this->withCookie('locale', 'fil')->get('/')
        ->assertSee('translate="no"', false)
        ->assertSee('<meta name="google" content="notranslate">', false);
});

it('gives every page one canonical address without the query string', function () {
    $this->get('/?fbclid=abc')->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    $this->get('/passenger?route=1')->assertSee('<link rel="canonical" href="'.url('/passenger').'">', false);
});

it('keeps the demo copy out of search engines', function () {
    config(['app.demo' => true]);

    $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    $this->get('/robots.txt')->assertSee('Disallow: /')->assertDontSee('Sitemap:');
    $this->get('/sitemap.xml')->assertNotFound();
});

it('gives every public page its own title and keeps staff pages out of search', function () {
    $titles = collect(['/', '/passenger', '/fares', '/announcements', '/privacy'])
        ->map(fn ($u) => str($this->get($u)->getContent())->between('<title>', '</title>')->toString());

    expect($titles->unique())->toHaveCount(5)
        ->and($titles->every(fn ($t) => mb_strlen($t) >= 30))->toBeTrue();

    $this->get('/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    $this->get('/forgot-password')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    $this->get('/sitemap.xml')->assertSee(route('fares'))->assertSee(route('privacy'));
});

it('describes the site for AI assistants in llms.txt', function () {
    $this->get('/llms.txt')->assertOk()->assertSee('# ByahengPabama')->assertSee(route('fares'));
});

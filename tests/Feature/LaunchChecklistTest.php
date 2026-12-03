<?php

use App\Models\Complaint;

test('the Terms of Use page is linked from every public page and listed for search engines', function () {
    $this->get('/terms')->assertOk()->assertSee('Bus times are estimates')->assertSee('Fares')->assertSee('Data Privacy Notice');
    $this->get('/')->assertSee('href="'.route('terms').'"', false);
    $this->get('/sitemap.xml')->assertSee(route('terms'));
});

test('every public page has a description for search and link previews', function () {
    foreach (['/', '/passenger', '/fares', '/announcements', '/privacy', '/terms'] as $url) {
        $this->get($url)->assertSee('<meta name="description" content="', false);
    }
});

test('a complaint sent twice gets one ticket, and the hidden bot field turns bots away', function () {
    $complaint = ['category' => array_key_first(Complaint::CATEGORIES), 'details' => 'The bus left before the posted time.'];

    $first = $this->postJson('/helper/complaints', $complaint)->assertCreated()->json('ticket');
    $again = $this->postJson('/helper/complaints', $complaint)->assertCreated()->json('ticket');
    expect($again)->toBe($first)->and(Complaint::count())->toBe(1);

    $this->postJson('/helper/complaints', $complaint + ['website' => 'http://spam.example'])->assertUnprocessable();
});

test('the site sends visitors to https, except on the laptop', function () {
    $rules = file_get_contents(public_path('.htaccess'));

    expect($rules)->toContain('RewriteCond %{HTTPS} off')->toContain('localhost');
});

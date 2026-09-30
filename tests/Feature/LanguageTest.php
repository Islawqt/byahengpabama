<?php

use App\Models\User;
use App\Support\TranslationKeys;

it('has every phrase the public pages use in English and Filipino', function () {
    $used = TranslationKeys::used();

    foreach (['en', 'fil'] as $locale) {
        $missing = array_diff($used, array_keys(TranslationKeys::load($locale)));
        expect($missing)->toBe([], "Missing in lang/{$locale}.json");
    }

    $unused = array_diff(array_keys(TranslationKeys::load('fil')), $used);
    expect(array_values($unused))->toBe([], 'Unused phrases in lang/fil.json');
});

it('keeps the same placeholders in the Filipino phrases', function () {
    foreach (TranslationKeys::load('fil') as $english => $filipino) {
        preg_match_all('/:[a-z]+/', $english, $a);
        preg_match_all('/:[a-z]+/', $filipino, $b);
        expect(array_unique($b[0]))->toEqualCanonicalizing(array_unique($a[0]), $english);
        expect(substr_count($filipino, '|'))->toBe(substr_count($english, '|'), $english);
    }
});

it('switches language with a cookie and updates html lang', function () {
    $this->get('/')->assertSee('<html lang="en"', false)->assertSee('Track a bus');

    $this->get('/lang/fil')->assertRedirect()->assertCookie('bp_lang', 'fil', false);

    $this->withUnencryptedCookie('bp_lang', 'fil')->get('/')
        ->assertSee('<html lang="fil"', false)
        ->assertSee('I-track ang bus');

    $this->withUnencryptedCookie('bp_lang', 'fil')->get('/login')->assertSee('Mag-log in');
});

it('ignores unknown languages and keeps admin pages in English', function () {
    $this->withUnencryptedCookie('bp_lang', 'xx')->get('/')->assertSee('<html lang="en"', false);
    $this->get('/lang/xx')->assertNotFound();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->withUnencryptedCookie('bp_lang', 'fil')->get('/admin')
        ->assertSee('<html lang="en"', false);
});

it('exports the review sheet with every phrase', function () {
    $path = 'storage/framework/testing-translations.csv';
    $this->artisan('app:translations-export', ['--path' => $path])->assertSuccessful();

    $rows = array_map('str_getcsv', file(base_path($path), FILE_IGNORE_NEW_LINES));
    @unlink(base_path($path));

    expect(ltrim($rows[0][0], "\u{FEFF}"))->toBe('key')
        ->and(count($rows) - 1)->toBe(count(TranslationKeys::used()));
});

it('shows the 404 page in Filipino too', function () {
    $this->withUnencryptedCookie('bp_lang', 'fil')->get('/wala-dito')
        ->assertNotFound()->assertSee('<html lang="fil"', false)->assertSee('Hindi namin makita ang page na iyan');
});

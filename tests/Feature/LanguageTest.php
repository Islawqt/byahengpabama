<?php

use App\Models\User;
use App\Support\TranslationKeys;
use Illuminate\Support\Carbon;

it('has every phrase the public pages use in English, Tagalog and Bisaya', function () {
    $used = TranslationKeys::used();

    foreach (['en', 'fil', 'ceb'] as $locale) {
        $missing = array_diff($used, array_keys(TranslationKeys::load($locale)));
        expect($missing)->toBe([], "Missing in lang/{$locale}.json");
    }

    foreach (['fil', 'ceb'] as $locale) {
        $unused = array_diff(array_keys(TranslationKeys::load($locale)), $used);
        expect(array_values($unused))->toBe([], "Unused phrases in lang/{$locale}.json");
    }
});

it('keeps the same placeholders in the Tagalog and Bisaya phrases', function (string $locale) {
    foreach (TranslationKeys::load($locale) as $english => $translated) {
        preg_match_all('/:[a-z]+/', $english, $a);
        preg_match_all('/:[a-z]+/', $translated, $b);
        expect(array_unique($b[0]))->toEqualCanonicalizing(array_unique($a[0]), $english);
        expect(substr_count($translated, '|'))->toBe(substr_count($english, '|'), $english);
    }
})->with(['fil', 'ceb']);

it('switches language with a cookie and updates html lang', function () {
    $this->get('/')->assertSee('<html lang="en"', false)->assertSee('Track a bus');

    $this->get('/lang/fil')->assertRedirect()->assertCookie('bp_lang', 'fil', false);

    $this->withUnencryptedCookie('bp_lang', 'fil')->get('/')
        ->assertSee('<html lang="fil"', false)
        ->assertSee('I-track ang bus');

    $this->withUnencryptedCookie('bp_lang', 'fil')->get('/login')->assertSee('Mag-log in');

    $this->get('/lang/ceb')->assertRedirect()->assertCookie('bp_lang', 'ceb', false);
    $this->withUnencryptedCookie('bp_lang', 'ceb')->get('/')
        ->assertSee('<html lang="ceb"', false)
        ->assertSee('I-track ang bus')
        ->assertSee('Tan-awa ang plete');
});

it('says how long ago in Bisaya', function () {
    app()->setLocale('ceb');
    Carbon::setLocale('ceb');

    expect(now()->subMinutes(5)->diffForHumans())->toBe('5 ka minuto na ang milabay');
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

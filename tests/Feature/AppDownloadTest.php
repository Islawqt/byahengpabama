<?php

use App\Models\BusRoute;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
    // A file of its own, so the tests never touch a real uploaded APK.
    config(['services.android.apk' => 'downloads/test-only.apk']);
    $this->apk = public_path('downloads/test-only.apk');
    @unlink($this->apk);
});

afterEach(function () {
    @unlink($this->apk);
});

it('offers the iPhone Home Screen steps, and the Android download only once the APK is uploaded', function () {
    $this->get('/')->assertOk()
        ->assertSee('data-app-for="ios"', false)
        ->assertSee('Put ByahengPabama on your Home Screen')
        ->assertDontSee('Download APK')
        ->assertSee('No sign-up, app optional');
    $this->get('/app')->assertOk()->assertSee('The Android app is coming soon.', false);

    file_put_contents($this->apk, str_repeat('x', 1258291)); // 1.2 MB
    $this->get('/')->assertOk()
        ->assertSee('data-app-for="android"', false)
        ->assertSee('Download APK · 1.2 MB')
        ->assertSee('/downloads/test-only.apk?v=', false);
    $this->get('/app')->assertOk()->assertSee('Download APK · 1.2 MB')->assertDontSee('coming soon');
});

it('shows the "Get the app" hint line only under a trip with a stop picked', function () {
    $route = BusRoute::first();
    $stop = $route->checkpoints->get(2);
    $this->get('/passenger')->assertOk()->assertDontSee('data-app-hint', false);
    $this->get('/passenger?route='.$route->id.'&from='.$stop->id)->assertOk()->assertSee('data-app-hint', false)->assertSee('Checking buses often?');
});

it('proves the app and the site belong together once the signing fingerprint is set', function () {
    $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);

    config(['services.android.sha256' => ['AA:BB:CC']]);
    $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertJsonPath('0.target.package_name', 'site.byahengpabama.app')
        ->assertJsonPath('0.target.sha256_cert_fingerprints.0', 'AA:BB:CC')
        ->assertJsonPath('0.relation.0', 'delegate_permission/common.handle_all_urls');
});

it('gives a page opened from the phone\'s saved copy a fresh form token', function () {
    $this->getJson('/helper/token')->assertOk()->assertJsonStructure(['token'])->assertHeader('Cache-Control', 'no-store, private');
    $this->get('/')->assertSee('name="bp-made"', false)->assertSee('data-token=', false);
});

it('lets Ally offer the app', function () {
    $this->get('/helper/text/en')->assertOk()
        ->assertJsonPath('topics.app', 'Get the app')
        ->assertJsonPath('app.apk', null)
        ->assertJsonPath('app.page', route('app'));
});

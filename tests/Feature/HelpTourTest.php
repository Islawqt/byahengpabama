<?php

use App\Models\Bus;
use App\Models\User;
use Database\Seeders\CorridorSeeder;
use Database\Seeders\FareScheduleSeeder;

/** The steps a page gives its Help tour. */
function tourSteps(string $html): array
{
    $json = str($html)->after('id="tour-steps"')->after('>')->before('</script>')->toString();

    return json_decode($json, true) ?? [];
}

beforeEach(function () {
    $this->seed([CorridorSeeder::class, FareScheduleSeeder::class]);
});

it('gives each public page a Help button and its own tour', function (string $url) {
    $html = $this->get($url)->assertOk()->assertSee('data-tour-start', false)->getContent();

    $steps = tourSteps($html);
    expect($steps)->not->toBeEmpty();
    foreach ($steps as $step) {
        expect($step)->toHaveKeys(['el', 'title', 'text'])
            ->and($step['title'])->not->toBe('')
            ->and($step['text'])->not->toBe('');
    }
})->with(['/', '/passenger', '/fares', '/announcements']);

it('shows the tour in Filipino when Filipino is chosen', function () {
    $html = $this->withUnencryptedCookie('bp_lang', 'fil')->get('/passenger')->getContent();

    expect(collect(tourSteps($html))->pluck('title'))->toContain('Ang iyong hintuan')
        ->and($html)->toContain('data-next="'.e(__('Next', [], 'fil')).'"');
});

it('gives the inspector page and the admin dashboard a tour', function () {
    Bus::factory()->create();

    $inspector = User::factory()->create();
    expect(collect(tourSteps($this->actingAs($inspector)->get('/inspector')->assertOk()->getContent()))->pluck('el'))
        ->toContain('#scan-btn', '#problem-btn', '#confirm-btn');

    $admin = User::factory()->admin()->create();
    expect(collect(tourSteps($this->actingAs($admin)->get('/admin')->assertOk()->getContent()))->pluck('el')->flatten())
        ->toContain('.admin-nav', '.admin-tabbar', '[data-tour=buses]');
});

it('keeps the tour script out of the page until Help is tapped', function () {
    $html = $this->get('/')->getContent();

    expect($html)->not->toMatch('/<(script|link)[^>]+(src|href)="[^"]*\/tour-[^"]*\.js"/');
});

it('names each tour and words the welcome question for new visitors', function () {
    $html = $this->get('/passenger')->getContent();

    expect($html)->toContain('data-page="passenger"')
        ->toContain('data-welcome-title="New to ByahengPabama?"')
        ->toContain('data-welcome-never="Do not ask me again"');

    $fil = $this->withUnencryptedCookie('bp_lang', 'fil')->get('/')->getContent();
    expect($fil)->toContain('data-welcome-title="Bago ka ba sa ByahengPabama?"');
});

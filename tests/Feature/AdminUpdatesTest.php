<?php

use App\Models\BusRoute;
use App\Models\Complaint;
use App\Models\LostItemReport;
use App\Models\User;
use Database\Seeders\CorridorSeeder;

beforeEach(fn () => $this->seed(CorridorSeeder::class));

function aged($model, int $days)
{
    $model->forceFill(['created_at' => now()->subDays($days)->subMinute()])->saveQuietly();

    return $model;
}

it('lists new complaints and lost items, and overdue ones after 3 days', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $fresh = Complaint::create(['category' => 'no_stop', 'details' => 'Did not stop at Aglayan', 'bus_number' => '109']);
    $late = aged(Complaint::create(['category' => 'staff', 'details' => 'Rude', 'status' => 'in_progress']), 4);
    aged(Complaint::create(['category' => 'other', 'details' => 'Solved', 'status' => 'resolved']), 5);
    $lost = aged(LostItemReport::create(['item' => 'bag', 'bus_route_id' => BusRoute::first()->id, 'time_of_day' => 'morning',
        'description' => 'Black bag', 'contact' => '0917 123 4567', 'status' => 'looking']), 3);

    $data = $this->actingAs($admin)->getJson('/admin/updates')->assertOk()->json();

    expect(collect($data['items'])->pluck('ticket')->all())->toBe([$late->ticket, $lost->ticket, $fresh->ticket])
        ->and($data['overdue'])->toBe(2)->and($data['unread'])->toBe(1)->and($data['count'])->toBe(3)
        ->and($data['items'][0]['age'])->toBe('4 days')
        ->and($data['items'][2]['url'])->toContain('#complaint-'.$fresh->id);

    // Nothing changed: an empty answer.
    $this->getJson('/admin/updates?v='.$data['version'])->assertNoContent();
});

it('marks new items as seen for this admin only; overdue ones stay', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $other = User::factory()->create(['role' => 'admin']);
    Complaint::create(['category' => 'other', 'details' => 'New one']);
    aged(Complaint::create(['category' => 'other', 'details' => 'Old one']), 4);

    $this->actingAs($admin)->postJson('/admin/updates/seen')->assertOk()->assertJson(['unread' => 0, 'overdue' => 1, 'count' => 1]);
    $this->actingAs($other)->getJson('/admin/updates')->assertJson(['unread' => 1, 'count' => 2]);
});

it('shows the bell on admin pages, the theme switch in the menu, and keeps it from inspectors', function () {
    Complaint::create(['category' => 'other', 'details' => 'New one']);
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
        ->assertSee('data-updates-bell', false)->assertSee('Mark all as seen')->assertSee('Dark mode')
        ->assertSee('id="updates-panel"', false);

    $this->actingAs(User::factory()->create(['role' => 'inspector']))->getJson('/admin/updates')->assertForbidden();
});

it('gives complaint and lost item cards an anchor the bell can open', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $c = Complaint::create(['category' => 'other', 'details' => 'New one']);
    $this->actingAs($admin)->get('/admin/complaints')->assertSee('id="complaint-'.$c->id.'"', false);
});

it('groups the sidebar into Complaints, Reports and System, open on the current page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get('/admin/lost-items')->assertOk()
        ->assertSee('aria-controls="admin-group-complaints"', false)
        ->assertSee('class="admin-group is-open"', false)
        ->assertSee('aria-controls="admin-group-reports"', false)
        ->assertSee('aria-controls="admin-group-system"', false);
});

it('gives computers a droplet that folds the sidebar to icons, remembered before the page draws', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()
        ->assertSee('data-admin-fold', false)->assertSee("localStorage.getItem('admin-mini')", false)->assertSee('data-admin-tip', false);
});

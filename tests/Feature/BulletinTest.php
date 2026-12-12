<?php

use App\Models\Announcement;
use App\Models\User;

function post(array $attributes = []): Announcement
{
    return Announcement::create($attributes + [
        'title' => 'Road work in Maramag',
        'body' => "One lane is closed near the bridge.\n\nExpect 15 minutes of delay.",
        'category' => 'Advisory',
        'published_at' => now()->subHour(),
    ]);
}

it('shows only live posts on the landing page and the board', function () {
    post(['title' => 'Live post']);
    post(['title' => 'Draft post', 'published_at' => null]);
    post(['title' => 'Scheduled post', 'published_at' => now()->addDay()]);
    post(['title' => 'Expired post', 'expires_at' => now()->subMinute()]);

    foreach (['/', '/announcements'] as $page) {
        $this->get($page)->assertOk()->assertSee('Live post')
            ->assertDontSee('Draft post')->assertDontSee('Scheduled post')->assertDontSee('Expired post');
    }
});

it('opens a live post with Open Graph tags and hides the rest', function () {
    $live = post();
    $this->get("/announcements/{$live->id}")->assertOk()
        ->assertSee('<meta property="og:title" content="Road work in Maramag"', false)
        ->assertSee('Expect 15 minutes of delay.');

    $this->get('/announcements/'.post(['published_at' => null])->id)->assertNotFound();
    $this->get('/announcements/'.post(['expires_at' => now()->subMinute()])->id)->assertNotFound();
});

it('shows pinned posts first and filters by category', function () {
    post(['title' => 'Older pinned', 'is_pinned' => true, 'published_at' => now()->subDays(3)]);
    post(['title' => 'Newest schedule', 'category' => 'Schedule']);

    $this->get('/announcements')->assertSeeInOrder(['Older pinned', 'Newest schedule']);
    $this->get('/announcements?category=Schedule')->assertSee('Newest schedule')->assertDontSee('Older pinned');
});

it('shows the Filipino title and body when set, and English otherwise', function () {
    post(['title' => 'Holiday trips', 'title_fil' => 'Biyahe sa Undas', 'body_fil' => 'Dagdag na biyahe.']);
    post(['title' => 'English only']);

    $this->withUnencryptedCookie('bp_lang', 'fil')->get('/announcements')
        ->assertSee('Biyahe sa Undas')->assertDontSee('Holiday trips')->assertSee('English only');
});

it('lets admins publish, schedule, draft, pin and unpublish posts', function () {
    $admin = User::factory()->admin()->create();
    $form = ['title' => 'New early trip', 'body' => 'A 4:00 AM trip starts Monday.', 'category' => 'Schedule'];

    $this->actingAs($admin)->post('/admin/bulletins', $form + ['publish' => 'now'])->assertRedirect('/admin/bulletins');
    $this->post('/admin/bulletins', ['title' => 'Later'] + $form + ['publish' => 'schedule', 'publish_at' => now()->addDay()->format('Y-m-d\TH:i')]);
    $this->post('/admin/bulletins', ['title' => 'Draft'] + $form + ['publish' => 'draft']);

    expect(Announcement::pluck('title', 'title')->map(fn ($t) => Announcement::firstWhere('title', $t)->status())->all())
        ->toBe(['New early trip' => 'live', 'Later' => 'scheduled', 'Draft' => 'draft']);

    $live = Announcement::firstWhere('title', 'New early trip');
    expect($live->created_by)->toBe($admin->id);

    $this->patch("/admin/bulletins/{$live->id}/pin");
    expect($live->fresh()->is_pinned)->toBeTrue();

    $this->patch("/admin/bulletins/{$live->id}/unpublish");
    expect($live->fresh()->status())->toBe('draft');

    $this->delete("/admin/bulletins/{$live->id}");
    expect(Announcement::find($live->id))->toBeNull();
});

it('rejects a schedule time in the past and unknown categories', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/bulletins', [
        'title' => 'x', 'body' => 'y', 'category' => 'Gossip', 'publish' => 'schedule', 'publish_at' => now()->subDay()->format('Y-m-d\TH:i'),
    ])->assertSessionHasErrors(['category', 'publish_at']);
});

it('keeps bulletin management away from inspectors', function () {
    $inspector = User::factory()->create();

    $this->actingAs($inspector)->get('/admin/bulletins')->assertForbidden();
    $this->post('/admin/bulletins', ['title' => 'x'])->assertForbidden();
});

it('keeps Tagalog and Bisaya versions in their own table and links the category by id', function () {
    $post = post(['title' => 'Holiday trips', 'category' => 'Schedule', 'title_fil' => 'Biyahe sa Undas', 'body_ceb' => 'Dugang byahe.']);

    expect($post->fresh()->announcement_category_id)->toBe(\App\Models\AnnouncementCategory::idFor('Schedule'))
        ->and($post->fresh()->category)->toBe('Schedule')
        ->and(\App\Models\AnnouncementTranslation::where('announcement_id', $post->id)->pluck('locale')->sort()->values()->all())->toBe(['ceb', 'fil'])
        ->and($post->fresh()->title_fil)->toBe('Biyahe sa Undas')
        ->and($post->fresh()->body_ceb)->toBe('Dugang byahe.');

    // Clearing a language removes its row.
    $post->fresh()->update(['title_fil' => null]);
    expect(\App\Models\AnnouncementTranslation::where('announcement_id', $post->id)->pluck('locale')->all())->toBe(['ceb']);

    // Deleting the post deletes its versions.
    $post->delete();
    expect(\App\Models\AnnouncementTranslation::count())->toBe(0);
});

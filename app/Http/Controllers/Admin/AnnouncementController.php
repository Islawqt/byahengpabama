<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'posts' => Announcement::orderByDesc('is_pinned')
                ->orderByRaw('published_at IS NULL DESC')
                ->latest('published_at')
                ->latest('id')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.form', ['post' => new Announcement(['category' => AnnouncementCategory::defaultName()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = Announcement::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.announcements.index')->with('status', $this->savedMessage($post));
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', ['post' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));

        return redirect()->route('admin.announcements.index')->with('status', $this->savedMessage($announcement));
    }

    public function pin(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_pinned' => ! $announcement->is_pinned]);

        return back()->with('status', $announcement->is_pinned ? 'Pinned to the top.' : 'Unpinned.');
    }

    public function unpublish(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['published_at' => null]);

        return back()->with('status', "\"{$announcement->title}\" is now a draft and hidden from passengers.");
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('admin.announcements.index')->with('status', 'Post deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'title_fil' => ['nullable', 'string', 'max:150'],
            'title_ceb' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'body_fil' => ['nullable', 'string', 'max:2500'],
            'body_ceb' => ['nullable', 'string', 'max:2500'],
            'category' => ['required', Rule::in(Announcement::categories())],
            'bus_number' => ['nullable', 'string', 'max:20'],
            'is_pinned' => ['nullable', 'boolean'],
            'publish' => ['required', Rule::in(['now', 'schedule', 'draft'])],
            'publish_at' => ['nullable', 'required_if:publish,schedule', 'date', 'after:now'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ], [
            'publish_at.required_if' => 'Choose when to publish it.',
            'publish_at.after' => 'Pick a time in the future, or choose "Publish now".',
            'expires_at.after' => 'The end date must be in the future.',
        ]);

        $published = match ($data['publish']) {
            'now' => $request->route('announcement')?->published_at?->isPast() ? $request->route('announcement')->published_at : now(),
            'schedule' => Carbon::parse($data['publish_at']),
            default => null,
        };

        return [
            'title' => $data['title'],
            'title_fil' => $data['title_fil'] ?? null,
            'title_ceb' => $data['title_ceb'] ?? null,
            'body' => $data['body'],
            'body_fil' => $data['body_fil'] ?? null,
            'body_ceb' => $data['body_ceb'] ?? null,
            'category' => $data['category'],
            'bus_number' => filled($data['bus_number'] ?? null) ? trim($data['bus_number']) : null,
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'published_at' => $published,
            'expires_at' => $data['expires_at'] ?? null,
        ];
    }

    private function savedMessage(Announcement $post): string
    {
        return match ($post->status()) {
            'draft' => 'Saved as a draft. Passengers can\'t see it yet.',
            'scheduled' => 'Scheduled for '.$post->published_at->format('M j, g:i A').'.',
            default => 'Published. Passengers can see it now.',
        };
    }
}

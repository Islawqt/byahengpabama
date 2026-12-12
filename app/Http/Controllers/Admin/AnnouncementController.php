<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementCategory;
use App\Models\LostItemReport;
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

    public function create(Request $request): View
    {
        $found = LostItemReport::with('route.checkpoints', 'bus')->find($request->integer('from_lost'));

        return view('admin.announcements.form', [
            'post' => $found ? $this->foundPost($found) : new Announcement(['category' => AnnouncementCategory::defaultName()]),
        ]);
    }

    /**
     * A Lost and Found post started from a found item: what and where, in the
     * three languages. The description stays out, so the owner can prove the
     * item is theirs by describing it, and the passenger's contact never shows.
     */
    private function foundPost(LostItemReport $report): Announcement
    {
        $item = ['bag' => ['a bag', 'isang bag', 'usa ka bag'], 'phone' => ['a phone', 'isang cellphone', 'usa ka cellphone'],
            'wallet' => ['a wallet or ID', 'isang wallet o ID', 'usa ka pitaka o ID'], 'other' => ['an item', 'isang gamit', 'usa ka butang']][$report->item]
            ?? ['an item', 'isang gamit', 'usa ka butang'];
        $time = ['morning' => ['morning', 'umaga', 'buntag'], 'afternoon' => ['afternoon', 'hapon', 'hapon'], 'evening' => ['evening', 'gabi', 'gabii']][$report->time_of_day]
            ?? ['', '', ''];
        $bus = $report->bus?->number ?? $report->bus_number;
        $place = $report->route?->destination()?->name ? preg_replace('/\s+(Agora\s+)?Terminal$/i', '', $report->route->destination()->name) : null;
        $where = $bus ? "Bus {$bus}" : null;

        return new Announcement([
            'category' => AnnouncementCategory::byName()->has('Lost and Found') ? 'Lost and Found' : AnnouncementCategory::defaultName(),
            'bus_number' => $bus,
            'title' => 'Found: '.$item[0].($where ? " on {$where}" : ''),
            'body' => 'We found '.$item[0].($where ? " on {$where}" : ' on one of our buses').($place ? " (to {$place}, {$time[0]} trip)" : '').".\n\n"
                .'Is it yours? Call the Pabama hotline or ask at the terminal, and describe the item so staff know it is yours.',
            'title_fil' => 'Natagpuan: '.$item[1].($where ? " sa {$where}" : ''),
            'body_fil' => 'May natagpuan kaming '.preg_replace('/^isang /', '', $item[1]).($where ? " sa {$where}" : ' sa isa sa aming bus').($place ? " (papuntang {$place}, biyahe ng {$time[1]})" : '').".\n\n"
                .'Sa iyo ba ito? Tumawag sa hotline ng Pabama o magtanong sa terminal, at ilarawan ang gamit para malaman ng staff na sa iyo ito.',
            'title_ceb' => 'Nakit-an: '.$item[2].($where ? " sa {$where}" : ''),
            'body_ceb' => 'Naay among nakit-an nga '.preg_replace('/^usa ka /', '', $item[2]).($where ? " sa {$where}" : ' sa usa sa among bus').($place ? " (padulong {$place}, byahe sa {$time[2]})" : '').".\n\n"
                .'Imo ba kini? Tawag sa hotline sa Pabama o pangutana sa terminal, ug ihulagway ang butang aron mahibal-an sa staff nga imo kini.',
        ]);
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

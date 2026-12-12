<?php

namespace App\Support;

use App\Models\Complaint;
use App\Models\LostItemReport;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The admin bell: new complaints and lost item reports, and the ones still
 * open after OVERDUE_DAYS (a complaint still New or In progress, a lost item
 * still Looking). Shared hosting has no scheduler, so this is worked out
 * whenever an admin page asks (page load, then every minute while open).
 */
class AdminUpdates
{
    public const OVERDUE_DAYS = 3;

    /** New items are listed for this long (or until handled). */
    public const NEW_DAYS = 7;

    /** @return array{count:int, unread:int, overdue:int, version:string, items:list<array<string, mixed>>} */
    public static function for(User $user): array
    {
        $now = now();
        $cut = $now->copy()->subDays(self::OVERDUE_DAYS);
        $recent = $now->copy()->subDays(self::NEW_DAYS);
        $seen = $user->notifications_seen_at;

        $complaints = Complaint::query()
            ->whereIn('status', ['new', 'in_progress'])
            ->where(fn ($q) => $q->where('created_at', '<=', $cut)->orWhere(fn ($q) => $q->where('status', 'new')->where('created_at', '>=', $recent)))
            ->latest()->limit(40)->get()
            ->map(fn (Complaint $c) => self::item('complaint', $c->id, $c->ticket, $c->categoryLabel(),
                trim('Complaint · '.($c->bus_number ? 'Bus '.$c->bus_number.' · ' : '').$c->statusLabel()),
                $c->created_at, $cut, $seen, route('admin.complaints.index', ['status' => $c->status]).'#complaint-'.$c->id));

        $lost = LostItemReport::query()->with('route')
            ->where('status', 'looking')
            ->where(fn ($q) => $q->where('created_at', '<=', $cut)->orWhere('created_at', '>=', $recent))
            ->latest()->limit(40)->get()
            ->map(fn (LostItemReport $r) => self::item('lost', $r->id, $r->ticket, $r->itemLabel(),
                'Lost item · '.($r->route ? $r->route->directionLabel().', ' : '').mb_strtolower($r->timeLabel()).' · '.$r->statusLabel(),
                $r->created_at, $cut, $seen, route('admin.lost.index', ['status' => 'looking']).'#lost-'.$r->id));

        /** @var Collection<int, array<string, mixed>> $all */
        $all = $complaints->concat($lost);
        // Overdue first (oldest first: waiting longest), then new (newest first).
        $items = $all->where('overdue', true)->sortBy('at')->values()
            ->concat($all->where('overdue', false)->sortByDesc('at')->values())
            ->take(30)->values();

        $overdue = $items->where('overdue', true)->count();
        $unread = $items->where('unread', true)->count();

        return [
            'count' => $overdue + $items->where('overdue', false)->where('unread', true)->count(),
            'unread' => $unread,
            'overdue' => $overdue,
            'version' => md5($items->map(fn ($i) => $i['key'].($i['unread'] ? 'u' : '').($i['overdue'] ? 'o' : ''))->implode(',')),
            'items' => $items->all(),
        ];
    }

    private static function item(string $kind, int $id, string $ticket, string $title, string $detail, Carbon $at, Carbon $cut, ?Carbon $seen, string $url): array
    {
        $overdue = $at->lte($cut);

        return [
            'key' => $kind.'-'.$id,
            'kind' => $kind,
            'ticket' => $ticket,
            'title' => $title,
            'detail' => $detail,
            'overdue' => $overdue,
            'unread' => ! $overdue && ($seen === null || $at->gt($seen)),
            // "4 days" on an overdue pill; "5 min ago" otherwise.
            'age' => $overdue ? (int) $at->diffInDays(now()).' days' : $at->diffForHumans(short: true),
            'at' => $at->getTimestamp(),
            'url' => $url,
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BusRoute;
use App\Models\Complaint;
use App\Models\LostItemReport;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Services\FareMatrix;
use App\Services\HelperAi;
use App\Support\HelperText;
use App\Support\Duration;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Ally, the chat helper: a rule-based chat helper (no AI). These endpoints give it the
 * current bus positions, fares, announcements and contacts, and take complaints.
 */
class HelperController extends Controller
{
    /** Stops, directions, fares, contacts and the latest posts, fetched when the chat opens. */
    public function info(FareMatrix $matrix, Settings $settings, HelperAi $ai, BusTracker $tracker): JsonResponse
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        // News from the last 3 days counts as new; the newest one is shown as a banner.
        $fresh = Announcement::query()->live()->where('published_at', '>=', now()->subDays(3))->latest('published_at')->get();
        $banner = $fresh->first();

        return response()->json([
            'ai' => $ai->enabled(),
            // Towns and landmarks near each stop, for the chat's own rules.
            'near' => HelperAi::NEAR,
            // Header numbers: buses on the road now and news posted in the last 3 days.
            'onRoad' => $tracker->positions()->filter(fn (BusPosition $p) => in_array($p->status, BusPosition::ON_ROAD, true))->count(),
            'newNews' => $fresh->count(),
            'banner' => $banner ? [
                'id' => $banner->id,
                'title' => $banner->localizedTitle(),
                'text' => Str::limit(strip_tags($banner->localizedBody()), 90),
                'url' => route('announcements.show', $banner),
            ] : null,
            'routes' => $routes->map(fn (BusRoute $r) => [
                'id' => $r->id,
                'to' => $r->destination()?->name,
                'stops' => $r->checkpoints->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'lat' => $c->latitude, 'lng' => $c->longitude, 'hotlines' => $c->hotlines ?: (object) []])->values(),
            ])->values(),
            'fares' => $routes->map(fn (BusRoute $r) => $matrix->forRoute($r))->values(),
            'contacts' => [
                'hotline' => $settings->real('company.hotline'),
                'email' => $settings->real('company.email'),
                'hours' => $settings->real('company.hours'),
                'address' => $settings->real('company.address'),
            ],
            'posts' => Announcement::query()->live()->latest('published_at')->limit(3)->get()
                ->map(fn (Announcement $a) => ['title' => $a->localizedTitle(), 'url' => route('announcements.show', $a)]),
        ]);
    }

    /** The next buses to a stop, from the latest checkpoint reports. */
    public function buses(Request $request, BusTracker $tracker): JsonResponse
    {
        $route = BusRoute::with('checkpoints')->find($request->integer('route'));
        $stop = $route?->stop($request->integer('stop'));
        abort_unless($route && $stop, 404);

        // Between two stops ("Use my location"): how far along to the next one.
        $along = max(0, min(0.95, round((float) $request->input('at', 0), 2)));
        $buses = $tracker->approaching($route, $stop, $along)->take(3)->values()->map(fn (BusPosition $p, int $n) => [
            'bus' => $p->bus->label(),
            'class' => __($p->bus->class->label()),
            'status' => match (true) {
                $p->status === BusPosition::AT_TERMINAL && (bool) $p->etaMinutes => __('If it leaves now: about :time', ['time' => now()->addMinutes($p->etaMinutes)->format('g:i A')]),
                $p->lateMinutes > 0 => __('Delayed').' · '.__(':time late', ['time' => Duration::minutes($p->lateMinutes)]),
                $p->etaMinutes > 0 && $p->isMoving() => __('Around :time', ['time' => $p->arrivesAt()->format('g:i A')]),
                default => __($p->statusLabel()),
            },
            'tone' => BusPosition::toneFor($p->status),
            'eta' => match (true) {
                $p->isStopped() => __('Stopped'),
                $p->status === BusPosition::AT_TERMINAL => __('Not left yet'),
                $p->status === BusPosition::DELAYED && $p->etaMinutes !== null => $p->arrivesAt()->format('g:i A'),
                $p->etaMinutes === 0 => $n === 0 ? __('Arriving now') : __('Now'),
                $p->etaMinutes === null => null,
                default => Duration::minutes($p->etaMinutes),
            },
            'seen' => $p->checkpoint ? ($p->status === BusPosition::AT_TERMINAL ? __('Waiting at :stop', ['stop' => $p->checkpoint->name]) : __('Last seen at :stop', ['stop' => $p->checkpoint->name])).' · '.$p->report->reported_at->diffForHumans() : null,
            'problem' => $p->problem ? __($p->problem->label()) : null,
            'ago' => $p->report?->reported_at->diffForHumans(),
            'minutes' => $p->isMoving() || $p->status === BusPosition::AT_TERMINAL ? $p->etaMinutes : null,
            // How far the bus is between where it was last seen and this stop (an estimate).
            'from' => $p->isMoving() ? $p->checkpoint?->name : null,
            'progress' => $this->progress($p),
        ]);

        return response()->json([
            'stop' => $stop->name,
            'buses' => $buses,
            'link' => route('passenger', array_filter(['route' => $route->id, 'from' => $stop->id, 'at' => $along ?: null])),
        ]);
    }

    /** Share of the drive done, from the last report to the passenger's stop: elapsed / (elapsed + ETA). */
    private function progress(BusPosition $p): ?float
    {
        if (! $p->isMoving() || $p->etaMinutes === null || ! $p->report) {
            return null;
        }
        $elapsed = max(0, $p->report->reported_at->diffInMinutes(now()));
        $total = $elapsed + $p->etaMinutes;

        return $total > 0 ? round(min(0.97, max(0.03, $elapsed / $total)), 2) : null;
    }

    /**
     * A typed question the keyword rules missed: AI picks the topic and stops.
     * Only the question is sent; the chat answers from this system's own data.
     */
    public function understand(Request $request, HelperAi $ai): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:300'],
            'context' => ['nullable', 'array'],
            'context.topic' => ['nullable', 'string', 'max:20'],
            'context.from' => ['nullable', 'integer'],
            'context.to' => ['nullable', 'integer'],
            'context.recent' => ['nullable', 'array', 'max:2'],
            'context.recent.*' => ['nullable', 'string', 'max:300'],
        ]);

        $stops = BusRoute::with('checkpoints')->get()
            ->flatMap(fn (BusRoute $r) => $r->checkpoints)
            ->mapWithKeys(fn ($c) => [$c->id => $c->name])
            ->all();

        return response()->json($ai->sort($data['text'], $stops, $data['context'] ?? []));
    }

    /**
     * The current form token. Pages the phone keeps (sw.js) can be older than
     * the session, so they ask for a fresh token before sending anything.
     */
    public function token(): JsonResponse
    {
        return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
    }

    /** Ally's words in the given language (the site's own language is unchanged). */
    public function text(string $locale): JsonResponse
    {
        $was = app()->getLocale();
        app()->setLocale($locale);
        $text = HelperText::make();
        app()->setLocale($was);

        return response()->json($text);
    }

    public function storeComplaint(Request $request): JsonResponse
    {
        Complaint::pruneOld();

        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(Complaint::CATEGORIES))],
            'bus_number' => ['nullable', 'string', 'max:20'],
            'when' => ['nullable', 'string', 'max:60'],
            'details' => ['required', 'string', 'min:5', 'max:1000'],
            'contact' => ['nullable', 'string', 'max:120'],
            // A hidden field people never see: bots that fill every box are turned away.
            'website' => ['prohibited'],
        ]);

        // The same complaint sent twice (double tap, weak signal): one ticket.
        $same = Complaint::where('details', $data['details'])->where('category', $data['category'])
            ->where('created_at', '>=', now()->subMinutes(10))->first();
        if ($same) {
            return response()->json(['ticket' => $same->ticket], 201);
        }

        // On the shared demo site, contact details are never kept.
        if (config('app.demo')) {
            $data['contact'] = null;
        }
        $complaint = Complaint::create($data + ['locale' => app()->getLocale(), 'status' => 'new']);

        return response()->json(['ticket' => $complaint->ticket], 201);
    }

    /** Where a ticket stands. No details or contact are shown. */
    public function complaint(string $ticket): JsonResponse
    {
        $ticket = strtoupper(trim($ticket));

        // LF-…: a lost item report (the "Lost something?" form).
        if (str_starts_with($ticket, 'LF-')) {
            $report = LostItemReport::where('ticket', $ticket)->first();
            abort_unless($report, 404);

            return response()->json([
                'ticket' => $report->ticket,
                'status' => __($report->statusLabel()),
                'filed' => $report->created_at->diffForHumans(),
            ]);
        }

        $complaint = Complaint::where('ticket', $ticket)->first();
        abort_unless($complaint, 404);

        return response()->json([
            'ticket' => $complaint->ticket,
            'status' => __($complaint->statusLabel()),
            'filed' => $complaint->created_at->diffForHumans(),
        ]);
    }
}

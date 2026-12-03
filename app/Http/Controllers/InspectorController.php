<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Bus;
use App\Models\BusProblem;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\CheckpointReport;
use App\Services\BusPosition;
use App\Services\BusTracker;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InspectorController extends Controller
{
    /** How long an inspector can take back a report they just sent. */
    public const UNDO_MINUTES = 2;

    public function create(Request $request, BusTracker $tracker): View
    {
        $routes = BusRoute::with('checkpoints')->orderBy('id')->get();
        $user = $request->user();
        // Waiting sheds have no Line Inspector, so they are never a post.
        $checkpoints = $routes->first()?->reportingStops() ?? collect();

        // Inspectors are usually posted at one checkpoint: the one they last
        // sent a report from (newest saved), or the one they chose.
        $postId = (int) ($request->integer('post') ?: old('checkpoint_id', $user->checkpointReports()->latest('id')->value('checkpoint_id')));
        $post = $checkpoints->firstWhere('id', $postId);

        $buses = Bus::active()->with(['latestReport.checkpoint', 'openProblem'])->orderBy('number')->get();

        return view('inspector', [
            'buses' => $buses,
            // Opened from a bus's QR sticker (/inspector?bus=101): that bus is picked.
            'scannedBusId' => $buses->firstWhere('number', (string) $request->query('bus'))?->id,
            'routes' => $routes,
            'checkpoints' => $checkpoints,
            'post' => $post,
            'board' => $post ? $this->board($tracker, $routes, $post) : collect(),
            'sentToday' => $user->checkpointReports()->where('reported_at', '>=', today())->count(),
            'last' => $user->checkpointReports()->with(['bus', 'checkpoint'])->where('created_at', '>=', now()->subMinutes(self::UNDO_MINUTES))->latest('id')->first(),
            'check' => session('check'),
            'undoMinutes' => self::UNDO_MINUTES,
        ]);
    }

    /**
     * The route board: every bus coming toward the post from either side,
     * grouped under the checkpoint where it was last seen. Information only.
     *
     * @return Collection<int, array{bus: string, id: int, route: int, at: int, minutes: ?int, late: bool, stopped: bool}>
     */
    private function board(BusTracker $tracker, Collection $routes, Checkpoint $post): Collection
    {
        return $routes->flatMap(fn (BusRoute $route) => $tracker->approaching($route, $post)
            ->filter(fn (BusPosition $p) => $p->checkpoint && $p->checkpoint->id !== $post->id)
            ->map(fn (BusPosition $p) => [
                'bus' => $p->bus->number,
                'id' => $p->bus->id,
                'route' => $route->id,
                'at' => $p->checkpoint->id,
                'minutes' => $p->etaMinutes,
                'late' => $p->status === BusPosition::DELAYED,
                'stopped' => $p->isStopped(),
            ]))->values();
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'bus_id' => ['required', Rule::exists('buses', 'id')->where('is_active', true)],
            'bus_route_id' => ['required', 'exists:bus_routes,id'],
            'checkpoint_id' => ['required', 'exists:checkpoints,id'],
            'confirmed' => ['nullable', 'boolean'],
            // A report kept on the phone while there was no signal: the time
            // the inspector pressed Send (at most 6 hours ago).
            'pressed_at' => ['nullable', 'date', 'before:+10 minutes', 'after:-6 hours'],
        ], [
            'checkpoint_id.required' => 'Pick the checkpoint the bus passed.',
        ]);

        $bus = Bus::findOrFail($validated['bus_id']);
        $route = BusRoute::with('checkpoints')->findOrFail($validated['bus_route_id']);
        $checkpoint = $route->stop((int) $validated['checkpoint_id']);
        if ($checkpoint?->is_shed) {
            $checkpoint = null; // reports come from checkpoints only
        }
        $queued = filled($validated['pressed_at'] ?? null);
        $at = $queued ? CarbonImmutable::parse($validated['pressed_at'])->setTimezone(config('app.timezone'))->min(now()) : now()->toImmutable();

        if (! $checkpoint) {
            return $this->answer($request, false, 'That checkpoint is not on the '.$route->name.' route.', status: 422);
        }

        $duplicate = CheckpointReport::where('bus_id', $bus->id)
            ->where('checkpoint_id', $checkpoint->id)
            ->where('bus_route_id', $route->id)
            ->where('reported_at', '>=', $at->subMinutes(app(Settings::class)->get('reports.duplicate_minutes')))
            ->exists();

        if ($duplicate) {
            return $this->answer($request, true, $bus->label().' was already marked at '.$checkpoint->name.' a moment ago.');
        }

        // Does this look wrong? Then ask first; a report sent anyway is flagged.
        $doubt = $this->doubt($bus, $route, $checkpoint, $at);
        if ($doubt && ! $queued && ! ($validated['confirmed'] ?? false)) {
            $check = ['bus_id' => $bus->id, 'bus' => $bus->label(), 'route_id' => $route->id, 'checkpoint_id' => $checkpoint->id, 'post' => $checkpoint->name, 'reason' => $doubt];

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'check' => $check], 409)
                : redirect()->route('inspector')->with('check', $check);
        }

        $report = $request->user()->checkpointReports()->create([
            'bus_id' => $bus->id,
            'bus_route_id' => $route->id,
            'checkpoint_id' => $checkpoint->id,
            'reported_at' => $at,
            'flag' => $doubt,
        ]);
        if ($doubt) {
            AuditLog::record('report.flagged', $bus->label().' at '.$checkpoint->name.': '.$doubt);
        }

        return $this->answer($request, true, $bus->label().' marked at '.$checkpoint->name.'.', $report);
    }

    /**
     * Why a report looks wrong, or null. Two checks: the bus was already
     * reported past this checkpoint on this trip, or it got here faster than
     * the road allows (less than half the usual travel time).
     */
    private function doubt(Bus $bus, BusRoute $route, Checkpoint $checkpoint, $at): ?string
    {
        $last = $bus->reports()->with('checkpoint')
            ->where('bus_route_id', $route->id)
            ->where('reported_at', '>=', $at->subHours(4))
            ->where('reported_at', '<=', $at)
            ->latest('reported_at')->first();
        if (! $last || ! ($from = $route->stop($last->checkpoint_id))) {
            return null;
        }

        $here = $checkpoint->pivot ?? $route->stop($checkpoint->id)?->pivot;
        $ago = (int) $last->reported_at->diffInMinutes($at);

        if ($from->pivot->sequence > $here->sequence) {
            return "It was marked at {$from->name} {$ago} min ago, going to ".$route->destination()?->name.'. That is already past '.$checkpoint->name.'.';
        }

        if ($from->pivot->sequence < $here->sequence) {
            $usual = app(BusTracker::class)->minutesBetween($route, $from, $checkpoint);
            if ($usual >= 10 && $ago < $usual / 2) {
                return "It was marked at {$from->name} only {$ago} min ago. The trip here usually takes about {$usual} min.";
            }
        }

        return null;
    }

    /** Take back your own report within a couple of minutes (a wrong tap). */
    public function undo(Request $request, CheckpointReport $report): RedirectResponse|JsonResponse
    {
        abort_unless($report->user_id === $request->user()->id, 403);
        if ($report->created_at->lt(now()->subMinutes(self::UNDO_MINUTES))) {
            return $this->answer($request, false, 'Too late to undo. Ask an admin to remove it.', status: 422);
        }

        $label = $report->bus->label().' at '.$report->checkpoint->name;
        $report->delete();
        AuditLog::record('report.undone', $label);

        return $this->answer($request, true, "Undone: {$label}.");
    }

    private function answer(Request $request, bool $ok, string $message, ?CheckpointReport $report = null, int $status = 200): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $ok,
                'message' => $message,
                'report' => $report ? ['id' => $report->id, 'undo' => route('inspector.reports.undo', $report), 'time' => $report->reported_at->format('g:i A')] : null,
            ], $ok ? 200 : $status);
        }

        return $ok
            ? redirect()->route('inspector')->with('status', $message)
            : back()->withInput()->withErrors(['checkpoint_id' => $message]);
    }

    /**
     * The bus stopped on the road: passengers see it as Stopped, not as the
     * next bus. It clears by itself when the bus is reported again.
     */
    public function problem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bus_id' => ['required', Rule::exists('buses', 'id')->where('is_active', true)],
            'kind' => ['required', Rule::in(array_keys(BusProblem::KINDS))],
            'checkpoint_id' => ['nullable', 'exists:checkpoints,id'],
        ], [
            'bus_id.required' => 'Scan the bus that has the problem.',
        ]);

        $bus = Bus::findOrFail($validated['bus_id']);
        $open = $bus->problems()->open()->latest('reported_at')->first();

        if ($open) {
            $open->update(['kind' => $validated['kind']]);
        } else {
            $bus->problems()->create([
                'user_id' => $request->user()->id,
                'kind' => $validated['kind'],
                'checkpoint_id' => $validated['checkpoint_id'] ?? null,
                'reported_at' => now(),
            ]);
        }

        return redirect()->route('inspector')->with('status', $bus->label().' marked Stopped: '.BusProblem::KINDS[$validated['kind']].'.');
    }
}

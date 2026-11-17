<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\BusRoute;
use App\Models\Checkpoint;
use App\Models\PassengerLookup;
use App\Models\User;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns the records the system already keeps (checkpoint reports, passenger
 * lookups, bulletin views) into the figures on the admin analytics page.
 *
 * A "trip" is worked out from the reports, not stored: reports of one bus on
 * one route, in stop order, with no gap longer than the report age limit.
 */
class Analytics
{
    /** A segment this many minutes slower than the estimate is flagged. */
    public const SLOW_BY_MINUTES = 3;

    public function __construct(private BusTracker $tracker, private Settings $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function report(CarbonImmutable $from, CarbonImmutable $to, ?BusRoute $only = null): array
    {
        $start = $from->startOfDay();
        $end = $to->endOfDay();

        $routes = BusRoute::with('checkpoints')->orderBy('id')->get()
            ->when($only, fn (Collection $all) => $all->where('id', $only->id))
            ->keyBy('id');

        $reports = DB::table('checkpoint_reports')
            ->whereBetween('reported_at', [$start, $end])
            ->whereIn('bus_route_id', $routes->keys())
            ->orderBy('bus_id')->orderBy('reported_at')->orderBy('id')
            ->get(['bus_id', 'bus_route_id', 'checkpoint_id', 'user_id', 'reported_at']);

        $lookups = PassengerLookup::query()->toBase()
            ->whereBetween('created_at', [$start, $end])
            ->whereIn('bus_route_id', $routes->keys())
            ->get(['bus_route_id', 'stop_id', 'destination_id', 'created_at']);

        [$segments, $completedTrips] = $this->trips($reports, $routes);
        $names = Checkpoint::pluck('name', 'id');

        return [
            'summary' => [
                'reports' => $reports->count(),
                'trips' => $completedTrips,
                'buses' => $reports->unique('bus_id')->count(),
                'lookups' => $lookups->count(),
                // Breakdowns, flat tires and other stops marked in the period.
                'problems' => DB::table('bus_problems')->whereBetween('reported_at', [$start, $end])->count(),
            ],
            'segments' => $this->segments($segments, $routes),
            'days' => $this->perDay($reports, $start, $end),
            'checkpoints' => $this->perCheckpoint($reports, $routes),
            'inspectors' => $this->perInspector($reports),
            'stops' => $lookups->countBy('stop_id')->sortDesc()
                ->map(fn (int $count, int $id) => ['stop' => $names[$id] ?? '—', 'lookups' => $count])->values()->all(),
            'hours' => $this->perHour($lookups),
            'pairs' => $lookups->whereNotNull('destination_id')
                ->countBy(fn ($l) => $l->stop_id.'-'.$l->destination_id)->sortDesc()->take(10)
                ->map(function (int $count, string $pair) use ($names) {
                    [$a, $b] = explode('-', $pair);

                    return ['from' => $names[$a] ?? '—', 'to' => $names[$b] ?? '—', 'lookups' => $count];
                })->values()->all(),
            'announcements' => Announcement::whereNotNull('published_at')->where('published_at', '<=', now())->orderByDesc('view_count')->latest('published_at')
                ->limit(20)->get()
                ->map(fn (Announcement $post) => [
                    'title' => $post->title,
                    'category' => $post->category,
                    'published' => $post->published_at->format('M j, Y'),
                    'views' => (int) $post->view_count,
                ])->all(),
        ];
    }

    /**
     * Follow each bus through its reports. Returns the travel minutes measured
     * on every segment ([route id][from sequence] => minutes[]) and how many
     * trips reached the last stop.
     *
     * @return array{0: array<int, array<int, list<float>>>, 1: int}
     */
    private function trips(Collection $reports, Collection $routes): array
    {
        $sequence = $routes->map(fn (BusRoute $r) => $r->checkpoints->mapWithKeys(fn ($c) => [$c->id => (int) $c->pivot->sequence]));
        $last = $routes->map(fn (BusRoute $r) => $r->checkpoints->count());
        $maxGap = $this->settings->get('eta.stale_after_minutes') * 60;

        $segments = [];
        $completed = 0;
        $bus = null;
        $trip = null; // ['route', 'seq', 'time', 'stops']

        foreach ($reports as $report) {
            $seq = $sequence[$report->bus_route_id][$report->checkpoint_id] ?? null;
            if ($seq === null) {
                continue;
            }
            $time = strtotime($report->reported_at);

            $continues = $trip && $bus === $report->bus_id && $trip['route'] === $report->bus_route_id
                && $seq > $trip['seq'] && $time - $trip['time'] <= $maxGap;

            if ($continues) {
                if ($seq === $trip['seq'] + 1) {
                    $segments[$report->bus_route_id][$trip['seq']][] = ($time - $trip['time']) / 60;
                }
                $trip = ['route' => $report->bus_route_id, 'seq' => $seq, 'time' => $time, 'stops' => $trip['stops'] + 1];
                if ($seq === $last[$report->bus_route_id]) {
                    $completed++;
                }
            } else {
                $trip = ['route' => $report->bus_route_id, 'seq' => $seq, 'time' => $time, 'stops' => 1];
            }
            $bus = $report->bus_id;
        }

        return [$segments, $completed];
    }

    /**
     * Average, shortest and longest measured time between consecutive stops,
     * beside the time the arrival estimates use.
     *
     * @return list<array<string, mixed>>
     */
    private function segments(array $measured, Collection $routes): array
    {
        $rows = [];

        foreach ($routes as $route) {
            $stops = $route->checkpoints->values();
            foreach ($stops as $i => $stop) {
                if (! isset($stops[$i + 1])) {
                    break;
                }
                $times = $measured[$route->id][$i + 1] ?? [];
                $estimate = $this->tracker->minutesBetween($route, $stop, $stops[$i + 1]);
                $average = $times ? (int) round(array_sum($times) / count($times)) : null;

                $rows[] = [
                    'route' => $route->name,
                    'from' => $stop->name,
                    'to' => $stops[$i + 1]->name,
                    'trips' => count($times),
                    'average' => $average,
                    'shortest' => $times ? (int) round(min($times)) : null,
                    'longest' => $times ? (int) round(max($times)) : null,
                    'estimate' => $estimate,
                    'difference' => $average === null ? null : $average - $estimate,
                    'slow' => $average !== null && $average - $estimate >= self::SLOW_BY_MINUTES,
                ];
            }
        }

        return $rows;
    }

    /**
     * @return list<array{date: string, label: string, reports: int}>
     */
    private function perDay(Collection $reports, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $counts = $reports->countBy(fn ($r) => substr($r->reported_at, 0, 10));
        $days = [];

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $days[] = ['date' => $day->toDateString(), 'label' => $day->format('M j'), 'reports' => $counts[$day->toDateString()] ?? 0];
        }

        return $days;
    }

    /**
     * Reports per checkpoint; one with none in the period needs a follow-up.
     *
     * @return list<array{checkpoint: string, reports: int, silent: bool}>
     */
    private function perCheckpoint(Collection $reports, Collection $routes): array
    {
        $counts = $reports->countBy('checkpoint_id');

        return $routes->flatMap(fn (BusRoute $r) => $r->checkpoints)->unique('id')->sortBy('pivot.sequence')
            ->map(fn (Checkpoint $c) => ['checkpoint' => $c->name, 'reports' => $counts[$c->id] ?? 0, 'silent' => ! isset($counts[$c->id])])
            ->values()->all();
    }

    /**
     * @return list<array{inspector: string, reports: int}>
     */
    private function perInspector(Collection $reports): array
    {
        $counts = $reports->countBy(fn ($r) => $r->user_id ?? 0)->sortDesc();
        $names = User::whereIn('id', $counts->keys())->pluck('name', 'id');

        return $counts->map(fn (int $count, int $id) => ['inspector' => $names[$id] ?? 'Deleted account', 'reports' => $count])->values()->all();
    }

    /**
     * Lookups for each hour of the day, 0 to 23.
     *
     * @return list<array{hour: int, label: string, lookups: int}>
     */
    private function perHour(Collection $lookups): array
    {
        $counts = $lookups->countBy(fn ($l) => (int) substr($l->created_at, 11, 2));

        return collect(range(0, 23))->map(fn (int $h) => [
            'hour' => $h,
            'label' => ($h % 12 ?: 12).($h < 12 ? ' AM' : ' PM'),
            'lookups' => $counts[$h] ?? 0,
        ])->all();
    }
}

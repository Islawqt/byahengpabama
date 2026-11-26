<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Services\Analytics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    /** Period shortcuts: key => [label, days back from today]. */
    public const PERIODS = ['today' => ['Today', 0], '7d' => ['Last 7 days', 6], '30d' => ['Last 30 days', 29]];

    /** Tables that can be downloaded: key => [title, columns (array key => heading)]. */
    public const TABLES = [
        'segments' => ['Travel times between checkpoints', ['route' => 'Route', 'from' => 'From', 'to' => 'To', 'trips' => 'Trips measured', 'average' => 'Average (min)', 'shortest' => 'Shortest (min)', 'longest' => 'Longest (min)', 'estimate' => 'Used for estimates (min)', 'difference' => 'Difference (min)']],
        'days' => ['Reports per day', ['date' => 'Date', 'reports' => 'Reports']],
        'checkpoints' => ['Reports per checkpoint', ['checkpoint' => 'Checkpoint', 'reports' => 'Reports']],
        'inspectors' => ['Reports per Line Inspector', ['inspector' => 'Line Inspector', 'reports' => 'Reports']],
        'stops' => ['Lookups per waiting stop', ['stop' => 'Waiting stop', 'lookups' => 'Lookups']],
        'hours' => ['Lookups per hour of the day', ['label' => 'Hour', 'lookups' => 'Lookups']],
        'pairs' => ['Fares checked most often', ['from' => 'From', 'to' => 'To', 'lookups' => 'Lookups']],
        'announcements' => ['Announcement views', ['title' => 'Announcement', 'category' => 'Category', 'published' => 'Published', 'views' => 'Views']],
    ];

    public function index(Request $request, Analytics $analytics): View
    {
        [$from, $to, $period] = $this->range($request);
        $routes = BusRoute::orderBy('id')->get();
        $route = $routes->firstWhere('id', $request->integer('route'));

        return view('admin.analytics', [
            'data' => $analytics->report($from, $to, $route),
            'from' => $from,
            'to' => $to,
            'period' => $period,
            'periods' => self::PERIODS,
            'routes' => $routes,
            'route' => $route,
            'query' => array_filter(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'route' => $route?->id]),
        ]);
    }

    /**
     * One table of the page as a CSV file (opens in Excel).
     */
    public function export(Request $request, Analytics $analytics, string $table): StreamedResponse
    {
        abort_unless(isset(self::TABLES[$table]), 404);

        [$from, $to] = $this->range($request);
        $route = BusRoute::find($request->integer('route'));
        $rows = $analytics->report($from, $to, $route)[$table];
        $columns = self::TABLES[$table][1];

        return response()->streamDownload(function () use ($rows, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // so Excel reads names like "Kibawe–CDO" correctly
            fputcsv($out, array_values($columns));
            foreach ($rows as $row) {
                // A name starting with = + - @ would run as a formula in Excel: quote it.
                fputcsv($out, array_map(fn (string $key) => self::safeCell($row[$key] ?? ''), array_keys($columns)));
            }
            fclose($out);
        }, "byahengpabama-{$table}-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * The chosen dates: a shortcut (?period=7d) or custom ?from=&to=. At most a year.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}
     */
    private function range(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:'.implode(',', array_keys(self::PERIODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $today = CarbonImmutable::today();

        if (! empty($validated['from']) && empty($validated['period'])) {
            $from = CarbonImmutable::parse($validated['from']);
            $to = min(CarbonImmutable::parse($validated['to'] ?? $today), $today);
            $from = max(min($from, $to), $to->subYear());

            return [$from, $to, 'custom'];
        }

        $period = $validated['period'] ?? '7d';

        return [$today->subDays(self::PERIODS[$period][1]), $today, $period];
    }
}

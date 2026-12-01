<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusRoute;
use App\Services\Analytics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Support\Reports\AnalyticsReport;
use App\Support\Reports\DocxWriter;
use App\Support\Reports\XlsxWriter;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            'formats' => self::FORMATS,
            'contents' => AnalyticsReport::CONTENTS,
        ]);
    }

    /** Download formats: key => [label, what it's for]. */
    public const FORMATS = [
        'pdf' => ['PDF', 'To print, send or attach. Pabama header, charts and page numbers.'],
        'xlsx' => ['Excel', 'To check or work with the numbers. One sheet per section.'],
        'docx' => ['Word', 'To edit or paste into a document. Headings and tables.'],
        'csv' => ['CSV', 'Raw data for other programs. A zip with one file per section.'],
    ];

    /**
     * The report for the period and direction on the page, as PDF, Excel,
     * Word or CSV, either as a short summary or in full.
     */
    public function download(Request $request, Analytics $analytics): Response|BinaryFileResponse
    {
        $choice = $request->validate([
            'format' => ['required', 'in:'.implode(',', array_keys(self::FORMATS))],
            'content' => ['required', 'in:'.implode(',', array_keys(AnalyticsReport::CONTENTS))],
            'route' => ['nullable', 'integer'],
        ]);
        [$from, $to] = $this->range($request);
        $route = BusRoute::find($request->integer('route'));
        $report = AnalyticsReport::make($analytics->report($from, $to, $route), $choice['content'], $from, $to, $route, $request->user());

        if ($choice['format'] === 'pdf') {
            abort_unless(class_exists(Dompdf::class), 501, 'PDF needs the dompdf library: run composer install on the server.');
            $pdf = new Dompdf(new Options(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true]));
            $pdf->loadHtml(view('reports.analytics-pdf', ['report' => $report])->render(), 'UTF-8');
            $pdf->setPaper('A4');
            $pdf->render();
            // Page numbers in the bottom right of every page.
            $pdf->getCanvas()->page_text(500, 812, 'Page {PAGE_NUM} of {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 7.5, [0.42, 0.42, 0.39]);

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$report->filename('pdf').'"',
            ]);
        }

        $path = tempnam(sys_get_temp_dir(), 'bp-report');
        match ($choice['format']) {
            'xlsx' => XlsxWriter::write($report, $path),
            'docx' => DocxWriter::write($report, $path),
            'csv' => self::csvZip($report, $path),
        };
        $types = [
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'csv' => 'application/zip',
        ];

        return response()->download($path, $report->filename($choice['format'] === 'csv' ? 'zip' : $choice['format']), ['Content-Type' => $types[$choice['format']]])
            ->deleteFileAfterSend();
    }

    /** CSV: summary.csv plus one file per section, zipped. Opens in Excel with names intact. */
    private static function csvZip(AnalyticsReport $report, string $path): void
    {
        $csv = function (array $rows): string {
            $out = fopen('php://temp', 'r+');
            fwrite($out, "\u{FEFF}"); // so Excel reads names like "Kibawe–CDO" correctly
            foreach ($rows as $row) {
                // A name starting with = + - @ would run as a formula in Excel: quote it.
                fputcsv($out, array_map(fn ($v) => self::safeCell($v), $row), escape: '');
            }
            rewind($out);

            return (string) stream_get_contents($out);
        };

        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $summary = [[$report->title], ['Period', $report->period()], ['Direction', $report->direction()], ['Made', $report->made->format('Y-m-d H:i').' by '.$report->by], []];
        foreach ($report->numbers as $label => $value) {
            $summary[] = [$label, $value];
        }
        $summary[] = [];
        foreach ($report->highlights as $line) {
            $summary[] = [$line];
        }
        $zip->addFromString('00-summary.csv', $csv($summary));
        foreach ($report->sections as $i => $section) {
            $rows = [array_values($section['columns'])];
            foreach ($section['rows'] as $row) {
                $rows[] = array_map(fn ($k) => $row[$k] ?? '', array_keys($section['columns']));
            }
            $zip->addFromString(sprintf('%02d-%s.csv', $i + 1, $section['key']), $csv($rows));
        }
        $zip->close();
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

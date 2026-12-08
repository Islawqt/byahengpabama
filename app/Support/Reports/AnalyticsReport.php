<?php

namespace App\Support\Reports;

use App\Http\Controllers\Admin\AnalyticsController;
use App\Models\BusRoute;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * One analytics report, ready for any format (PDF, Excel, Word, CSV):
 * the period, the key numbers, a few highlights, and the sections (tables).
 *
 * Summary: key numbers, highlights, reports per day and the top five of each
 * list. Full: every section of the Analytics page, with every row.
 */
final class AnalyticsReport
{
    public const CONTENTS = ['summary' => 'Summary', 'full' => 'Full report'];

    /** Sections in the summary, and how many rows each keeps. */
    private const SUMMARY = ['days' => null, 'inspectors' => 5, 'checkpoints' => 5, 'stops' => 5, 'pairs' => 5];

    /**
     * @param  array<string, mixed>  $data  Analytics::report()
     * @param  list<array{key: string, title: string, columns: array<string, string>, rows: list<array<string, mixed>>, chart: ?string}>  $sections
     */
    private function __construct(
        public readonly string $content,
        public readonly string $title,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?BusRoute $route,
        public readonly CarbonImmutable $made,
        public readonly string $by,
        public readonly array $numbers,
        public readonly array $highlights,
        public readonly array $sections,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function make(array $data, string $content, CarbonImmutable $from, CarbonImmutable $to, ?BusRoute $route, ?User $by): self
    {
        $s = $data['summary'];
        $numbers = [
            'Checkpoint reports' => $s['reports'],
            'Completed trips' => $s['trips'],
            'Buses in service' => $s['buses'],
            'Passenger lookups' => $s['lookups'],
            'Bus problems marked' => $s['problems'],
        ];

        $sections = [];
        foreach (AnalyticsController::TABLES as $key => [$title, $columns]) {
            if ($content === 'summary' && ! array_key_exists($key, self::SUMMARY)) {
                continue;
            }
            $rows = array_values($data[$key] ?? []);
            $limit = $content === 'summary' ? self::SUMMARY[$key] : null;
            if ($limit) {
                $rows = array_slice($rows, 0, $limit);
                $title = 'Top '.$limit.': '.lcfirst($title);
            }
            $sections[] = [
                'key' => $key,
                'title' => $title,
                'columns' => $columns,
                'rows' => $rows,
                // A bar chart for counts over time.
                'chart' => match ($key) { 'days' => 'reports', 'hours' => 'lookups', default => null },
            ];
        }

        return new self(
            $content,
            ($content === 'summary' ? 'Analytics summary' : 'Analytics report'),
            $from,
            $to,
            $route,
            CarbonImmutable::now(),
            $by?->name ?? 'ByahengPabama',
            $numbers,
            self::highlights($data),
            $sections,
        );
    }

    public function period(): string
    {
        return $this->from->isSameDay($this->to)
            ? $this->from->format('F j, Y')
            : $this->from->format('M j, Y').' to '.$this->to->format('M j, Y');
    }

    public function direction(): string
    {
        return $this->route?->name ?? 'Both directions';
    }

    public function filename(string $extension): string
    {
        return 'byahengpabama-'.($this->content === 'summary' ? 'summary' : 'report').'-'.$this->from->toDateString().'-to-'.$this->to->toDateString().'.'.$extension;
    }

    /** A cell as text: numbers as they are, empty as a dash. */
    public static function cell(mixed $value): string
    {
        return $value === null || $value === '' ? '—' : (string) $value;
    }

    /**
     * Short sentences about the period, for the reader in a hurry.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private static function highlights(array $data): array
    {
        $out = [];
        $days = collect($data['days'] ?? []);
        if ($days->sum('reports') > 0) {
            $top = $days->sortByDesc('reports')->first();
            $out[] = 'Busiest day for reports: '.CarbonImmutable::parse($top['date'])->format('l, M j').' ('.$top['reports'].' reports).';
            $out[] = 'Average of '.round($days->avg('reports'), 1).' checkpoint reports a day.';
        }
        if ($first = ($data['inspectors'][0] ?? null)) {
            $out[] = 'Most reports sent by '.$first['inspector'].' ('.$first['reports'].').';
        }
        $silent = collect($data['checkpoints'] ?? [])->where('silent', true)->pluck('checkpoint');
        if ($silent->isNotEmpty()) {
            $out[] = 'No reports from: '.$silent->implode(', ').'.';
        }
        $hours = collect($data['hours'] ?? []);
        if ($hours->sum('lookups') > 0) {
            $out[] = 'Passengers looked up buses most at '.$hours->sortByDesc('lookups')->first()['label'].'.';
        }
        if ($stop = ($data['stops'][0] ?? null)) {
            $out[] = 'Most looked-up waiting stop: '.$stop['stop'].' ('.$stop['lookups'].').';
        }
        $slow = collect($data['segments'] ?? [])->where('slow', true);
        if ($slow->isNotEmpty()) {
            $out[] = $slow->count().' '.($slow->count() === 1 ? 'stretch was' : 'stretches were').' slower than the estimate: '.$slow->map(fn ($s) => $s['from'].' to '.$s['to'])->implode('; ').'.';
        }

        return $out ?: ['No reports or lookups in this period yet.'];
    }
}

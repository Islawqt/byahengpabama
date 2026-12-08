{{-- Analytics report as PDF (dompdf: CSS 2.1, tables, no flexbox). --}}
@php
    $logo = 'data:image/png;base64,'.base64_encode((string) @file_get_contents(public_path('images/pabama-logo-report.png')));
    $red = '#B00000';
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $report->title }} · {{ $report->period() }}</title>
<style>
    @page { margin: 118px 44px 64px; }
    * { font-family: "DejaVu Sans", sans-serif; }
    body { color: #1A1A18; font-size: 10px; line-height: 1.45; }
    header { position: fixed; top: -96px; left: 0; right: 0; height: 80px; }
    footer { position: fixed; bottom: -44px; left: 0; right: 90px; height: 24px; color: #6B6A64; font-size: 8.5px; border-top: 1px solid #DEDCD8; padding-top: 6px; }
    .band { width: 100%; border-collapse: collapse; }
    .band td { vertical-align: middle; padding: 0; }
    .logo { width: 46px; height: 46px; }
    .org { font-size: 9px; color: #6B6A64; letter-spacing: .5px; }
    .title { font-size: 19px; font-weight: bold; color: #1A1A18; margin: 1px 0 0; }
    .meta { text-align: right; font-size: 9px; color: #4A4A45; line-height: 1.5; }
    .meta b { color: #1A1A18; }
    .rule { height: 4px; background: {{ $red }}; margin-top: 10px; }
    h2 { font-size: 12.5px; margin: 20px 0 8px; padding-bottom: 4px; border-bottom: 1.5px solid #1A1A18; page-break-after: avoid; }
    .numbers { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px; }
    .numbers td { width: 20%; background: #F4F3EF; border-radius: 6px; padding: 10px 10px 9px; vertical-align: top; }
    .numbers .v { font-size: 20px; font-weight: bold; color: {{ $red }}; line-height: 1.1; }
    .numbers .l { font-size: 8.5px; color: #4A4A45; margin-top: 3px; }
    ul.hl { margin: 0; padding: 0 0 0 14px; }
    ul.hl li { margin: 0 0 3px; }
    table.data { width: 100%; border-collapse: collapse; page-break-inside: auto; }
    table.data thead { display: table-header-group; }
    table.data tr { page-break-inside: avoid; }
    table.data th { background: #1B1B1B; color: #FFFFFF; font-size: 8.5px; text-align: left; padding: 6px 7px; font-weight: bold; }
    table.data td { padding: 5px 7px; border-bottom: 1px solid #E6E4DF; }
    table.data tr.alt td { background: #FAF9F6; }
    table.data .n { text-align: right; }
    .empty { color: #6B6A64; font-style: italic; padding: 6px 0; }
    .chart { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .chart td { padding: 2px 0; vertical-align: middle; }
    .chart .lab { width: 70px; color: #4A4A45; font-size: 8.5px; }
    .chart .bar { height: 11px; background: {{ $red }}; }
    .chart .val { width: 40px; text-align: right; font-size: 8.5px; font-weight: bold; }
    .note { color: #6B6A64; font-size: 8.5px; margin-top: 4px; }
    .keep { page-break-inside: avoid; }
</style>
</head>
<body>
<header>
    <table class="band"><tr>
        <td style="width:56px"><img class="logo" src="{{ $logo }}" alt=""></td>
        <td>
            <div class="org">PABAMA CORPORATION · BYAHENGPABAMA</div>
            <div class="title">{{ $report->title }}</div>
        </td>
        <td class="meta">
            <b>{{ $report->period() }}</b><br>
            {{ $report->direction() }}<br>
            Made {{ $report->made->format('M j, Y g:i A') }}
        </td>
    </tr></table>
    <div class="rule"></div>
</header>
<footer>
    Prepared by {{ $report->by }} · From Line Inspector checkpoint reports and anonymous passenger lookups.
</footer>

<main>
    <h2 style="margin-top:0">Key numbers</h2>
    <table class="numbers"><tr>
        @foreach ($report->numbers as $label => $value)
            <td><div class="v">{{ number_format($value) }}</div><div class="l">{{ $label }}</div></td>
        @endforeach
    </tr></table>

    <h2>Highlights</h2>
    <ul class="hl">
        @foreach ($report->highlights as $line)<li>{{ $line }}</li>@endforeach
    </ul>

    @foreach ($report->sections as $section)
        <div class="{{ count($section['rows']) <= 8 ? 'keep' : '' }}">
        <h2>{{ $section['title'] }}</h2>
        @if (! $section['rows'])
            <p class="empty">Nothing recorded in this period.</p>
        @else
            @if ($section['chart'])
                @php($max = max(1, ...array_map(fn ($r) => (int) ($r[$section['chart']] ?? 0), $section['rows'])))
                <table class="chart">
                    @foreach ($section['rows'] as $row)
                        @php($v = (int) ($row[$section['chart']] ?? 0))
                        <tr>
                            <td class="lab">{{ $row['label'] ?? $row['date'] ?? '' }}</td>
                            <td>@if ($v > 0)<div class="bar" style="width: {{ round($v / $max * 100, 1) }}%"></div>@endif</td>
                            <td class="val">{{ $v }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
            @if (! $section['chart'] || $report->content === 'full')
                <table class="data">
                    <thead><tr>
                        @foreach ($section['columns'] as $key => $heading)
                            <th class="{{ in_array($key, ['reports', 'lookups', 'views', 'trips', 'average', 'shortest', 'longest', 'estimate', 'difference'], true) ? 'n' : '' }}">{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($section['rows'] as $i => $row)
                            <tr class="{{ $i % 2 ? 'alt' : '' }}">
                                @foreach ($section['columns'] as $key => $heading)
                                    <td class="{{ is_int($row[$key] ?? null) || is_float($row[$key] ?? null) ? 'n' : '' }}">{{ \App\Support\Reports\AnalyticsReport::cell($row[$key] ?? null) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if ($section['key'] === 'segments')
                <p class="note">Measured from the reports of the same bus on the same trip. Difference = average minus the time used for estimates.</p>
            @endif
        @endif
        </div>
    @endforeach
</main>
</body>
</html>

<?php

namespace App\Support\Reports;

use ZipArchive;

/**
 * The report as an Excel workbook (.xlsx), written directly (no library):
 * a "Summary" sheet, then one sheet per section with a red header row that
 * stays in view, a filter on it, and columns sized to their content.
 * All text is stored as text, so nothing in a name can run as a formula.
 */
final class XlsxWriter
{
    // Cell styles (index into cellXfs below).
    private const NORMAL = 0, HEAD = 1, TITLE = 2, MUTED = 3, BOLD = 4, BIG = 5, NUM = 6;

    /** Sheet tab names (Excel allows 31 characters). */
    private const SHORT = [
        'segments' => 'Travel times', 'days' => 'Reports per day', 'checkpoints' => 'Per checkpoint',
        'inspectors' => 'Per inspector', 'stops' => 'Waiting stops', 'hours' => 'Lookups by hour',
        'pairs' => 'Top fare checks', 'announcements' => 'News views',
    ];

    public static function supported(): bool
    {
        return class_exists(ZipArchive::class);
    }

    public static function write(AnalyticsReport $r, string $path): void
    {
        $sheets = [['Summary', self::summary($r)]];
        $used = ['Summary' => true];
        foreach ($r->sections as $section) {
            $name = self::sheetName(self::SHORT[$section['key']] ?? $section['title'], $used);
            $sheets[] = [$name, self::section($r, $section)];
        }

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', self::types(count($sheets)));
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>'.self::e($r->title.' · '.$r->period()).'</dc:title><dc:creator>'.self::e($r->by).'</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">'.$r->made->utc()->format('Y-m-d\TH:i:s\Z').'</dcterms:created></cp:coreProperties>');
        $zip->addFromString('xl/workbook.xml', self::workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($sheets)));
        $zip->addFromString('xl/styles.xml', self::styles());
        foreach ($sheets as $i => [, $xml]) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $xml);
        }
        $zip->close();
    }

    /** @return string sheet XML */
    private static function summary(AnalyticsReport $r): string
    {
        $rows = [
            [[$r->title, self::TITLE]],
            [['Pabama Corporation · ByahengPabama', self::MUTED]],
            [],
            [['Period', self::BOLD], [$r->period()]],
            [['Direction', self::BOLD], [$r->direction()]],
            [['Made', self::BOLD], [$r->made->format('M j, Y g:i A').' by '.$r->by]],
            [],
            [['Key numbers', self::HEAD], ['', self::HEAD]],
        ];
        foreach ($r->numbers as $label => $value) {
            $rows[] = [[$label], [$value, self::BIG]];
        }
        $rows[] = [];
        $rows[] = [['Highlights', self::HEAD], ['', self::HEAD]];
        $merges = [];
        foreach ($r->highlights as $line) {
            $rows[] = [['• '.$line]];
            $merges[] = 'A'.count($rows).':B'.count($rows);
        }

        return self::sheet($rows, [26, 70], merges: $merges);
    }

    /** @param  array<string, mixed>  $section */
    private static function section(AnalyticsReport $r, array $section): string
    {
        $keys = array_keys($section['columns']);
        $rows = [
            [[$section['title'], self::TITLE]],
            [[$r->period().' · '.$r->direction(), self::MUTED]],
            [],
            array_map(fn ($h) => [$h, self::HEAD], array_values($section['columns'])),
        ];
        $widths = array_map(fn ($h) => mb_strlen($h) + 4, array_values($section['columns']));
        foreach ($section['rows'] as $row) {
            $cells = [];
            foreach ($keys as $c => $key) {
                $v = $row[$key] ?? null;
                $cells[] = is_int($v) || is_float($v) ? [$v, self::NUM] : [AnalyticsReport::cell($v)];
                $widths[$c] = min(60, max($widths[$c], mb_strlen((string) $v) + 2));
            }
            $rows[] = $cells;
        }
        if (! $section['rows']) {
            $rows[] = [['Nothing recorded in this period.', self::MUTED]];
        }

        return self::sheet($rows, $widths, freezeBelow: 4, filter: $section['rows'] ? [4, count($keys)] : null);
    }

    /**
     * @param  list<list<array{0: mixed, 1?: int}>>  $rows
     * @param  list<int|float>  $widths
     * @param  array{0: int, 1: int}|null  $filter  header row and column count
     */
    private static function sheet(array $rows, array $widths, ?int $freezeBelow = null, ?array $filter = null, array $merges = []): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $x .= '<sheetViews><sheetView workbookViewId="0" showGridLines="0">';
        if ($freezeBelow) {
            $x .= '<pane ySplit="'.$freezeBelow.'" topLeftCell="A'.($freezeBelow + 1).'" activePane="bottomLeft" state="frozen"/>';
        }
        $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>';
        foreach ($widths as $i => $w) {
            $x .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.max(8, $w).'" customWidth="1"/>';
        }
        $x .= '</cols><sheetData>';
        foreach ($rows as $n => $cells) {
            $ref = $n + 1;
            $long = ! isset($cells[0][1]) && is_string($cells[0][0] ?? null) && mb_strlen($cells[0][0]) > 95;
            $height = $long ? ' ht="'.(15 * (int) ceil(mb_strlen($cells[0][0]) / 95) + 4).'" customHeight="1"' : (isset($cells[0][1]) && $cells[0][1] === self::TITLE ? ' ht="26" customHeight="1"' : (isset($cells[0][1]) && $cells[0][1] === self::HEAD ? ' ht="22" customHeight="1"' : ''));
            $x .= '<row r="'.$ref.'"'.$height.'>';
            foreach ($cells as $c => $cell) {
                $addr = self::col($c).$ref;
                $style = $cell[1] ?? self::NORMAL;
                $v = $cell[0];
                $x .= is_int($v) || is_float($v)
                    ? '<c r="'.$addr.'" s="'.$style.'"><v>'.$v.'</v></c>'
                    : '<c r="'.$addr.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::e((string) $v).'</t></is></c>';
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';
        if ($filter) {
            $x .= '<autoFilter ref="A'.$filter[0].':'.self::col($filter[1] - 1).$filter[0].'"/>';
        }
        if ($merges) {
            $x .= '<mergeCells count="'.count($merges).'">'.implode('', array_map(fn ($m) => '<mergeCell ref="'.$m.'"/>', $merges)).'</mergeCells>';
        }

        return $x.'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            .'<fonts count="6">'
            .'<font><sz val="11"/><color rgb="FF1A1A18"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="16"/><color rgb="FF1A1A18"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF6B6A64"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF1A1A18"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FFB00000"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFB00000"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top/><bottom style="thin"><color rgb="FFDEDCD8"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="7">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'
            .'<xf numFmtId="164" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="left"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    /** @param  list<array{0: string, 1: string}>  $sheets */
    private static function workbook(array $sheets): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($sheets as $i => [$name]) {
            $x .= '<sheet name="'.self::e($name).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
        }
        $x .= '</sheets><definedNames>';
        foreach ($sheets as $i => [$name]) {
            if ($i > 0) {
                // Print the header rows on every page.
                $x .= '<definedName name="_xlnm.Print_Titles" localSheetId="'.$i.'">\''.self::e(str_replace("'", "''", $name)).'\'!$1:$4</definedName>';
            }
        }

        return $x.'</definedNames></workbook>';
    }

    private static function workbookRels(int $count): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($i = 1; $i <= $count; $i++) {
            $x .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }

        return $x.'<Relationship Id="rId'.($count + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private static function types(int $count): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>';
        for ($i = 1; $i <= $count; $i++) {
            $x .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $x.'</Types>';
    }

    /** @param  array<string, bool>  $used */
    private static function sheetName(string $title, array &$used): string
    {
        $name = trim(mb_substr(preg_replace('/[\[\]:*?\/\\\\]/', '', preg_replace('/^Top \d+: /', '', $title)), 0, 28));
        $base = $name;
        for ($n = 2; isset($used[$name]); $n++) {
            $name = $base.' '.$n;
        }
        $used[$name] = true;

        return $name;
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private static function e(string $s): string
    {
        // Control characters are not allowed in XML.
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

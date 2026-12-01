<?php

namespace App\Support\Reports;

use ZipArchive;

/**
 * The report as a Word document (.docx), written directly (no library), so it
 * can be edited or pasted into the paper: a title block, the key numbers,
 * highlights, then each section as a table with a dark header row that
 * repeats on every page. Page numbers in the footer.
 */
final class DocxWriter
{
    public static function supported(): bool
    {
        return class_exists(ZipArchive::class);
    }

    public static function write(AnalyticsReport $r, string $path): void
    {
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/><Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:title>'.self::e($r->title.' · '.$r->period()).'</dc:title><dc:creator>'.self::e($r->by).'</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">'.$r->made->utc()->format('Y-m-d\TH:i:s\Z').'</dcterms:created></cp:coreProperties>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/></Relationships>');
        $zip->addFromString('word/styles.xml', self::styles());
        $zip->addFromString('word/footer1.xml', self::footer($r));
        $zip->addFromString('word/document.xml', self::document($r));
        $zip->close();
    }

    private static function document(AnalyticsReport $r): string
    {
        $b = '';
        $b .= self::p('PABAMA CORPORATION · BYAHENGPABAMA', 'Kicker');
        $b .= self::p($r->title, 'Title');
        $b .= self::p($r->period().'  ·  '.$r->direction(), 'Subtitle');
        $b .= self::p('Made '.$r->made->format('M j, Y g:i A').' by '.$r->by, 'Muted');

        $b .= self::p('Key numbers', 'Heading1');
        $rows = [];
        foreach ($r->numbers as $label => $value) {
            $rows[] = [$label, number_format($value)];
        }
        $b .= self::table(['Measure', 'Count'], $rows, [6000, 3000], [false, true]);

        $b .= self::p('Highlights', 'Heading1');
        foreach ($r->highlights as $line) {
            $b .= self::p('•  '.$line, 'Bullet');
        }

        foreach ($r->sections as $s) {
            $b .= self::p($s['title'], 'Heading1');
            if (! $s['rows']) {
                $b .= self::p('Nothing recorded in this period.', 'Muted');

                continue;
            }
            $keys = array_keys($s['columns']);
            $numeric = array_map(fn ($k) => is_int($s['rows'][0][$k] ?? null) || is_float($s['rows'][0][$k] ?? null) || in_array($k, ['reports', 'lookups', 'views', 'trips'], true), $keys);
            // Column widths follow the content: longer names get more room.
            $total = 9638; // text width in twips (A4, 2 cm margins)
            $weights = array_map(function ($k) use ($s) {
                $longest = max(array_map(fn ($row) => mb_strlen(AnalyticsReport::cell($row[$k] ?? null)), $s['rows']));
                $word = max(array_map('mb_strlen', explode(' ', $s['columns'][$k])));

                return max($word + 6, min(22, $longest));
            }, $keys);
            $sum = array_sum($weights);
            $widths = array_map(fn ($w) => (int) floor($total * $w / $sum), $weights);
            $b .= self::table(array_values($s['columns']), array_map(fn ($row) => array_map(fn ($k) => AnalyticsReport::cell($row[$k] ?? null), $keys), $s['rows']), $widths, $numeric);
        }

        $b .= self::p('Prepared from Line Inspector checkpoint reports and anonymous passenger lookups. Bus positions between checkpoints are estimates.', 'Muted');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><w:body>'
            .$b
            .'<w:sectPr><w:footerReference w:type="default" r:id="rId2"/><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="567" w:footer="567" w:gutter="0"/></w:sectPr></w:body></w:document>';
    }

    /**
     * @param  list<string>  $head
     * @param  list<list<string>>  $rows
     * @param  list<int>  $widths
     * @param  list<bool>  $right
     */
    private static function table(array $head, array $rows, array $widths, array $right): string
    {
        $cell = function (string $text, int $w, bool $isHead, bool $alignRight, bool $alt) {
            $shade = $isHead ? '<w:shd w:val="clear" w:color="auto" w:fill="1B1B1B"/>' : ($alt ? '<w:shd w:val="clear" w:color="auto" w:fill="F7F6F3"/>' : '');
            $run = $isHead ? '<w:rPr><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="18"/></w:rPr>' : '<w:rPr><w:sz w:val="19"/></w:rPr>';

            return '<w:tc><w:tcPr><w:tcW w:w="'.$w.'" w:type="dxa"/>'.$shade.'</w:tcPr><w:p><w:pPr><w:spacing w:before="40" w:after="40"/>'.($alignRight ? '<w:jc w:val="right"/>' : '').'</w:pPr><w:r>'.$run.'<w:t xml:space="preserve">'.self::e($text).'</w:t></w:r></w:p></w:tc>';
        };
        $x = '<w:tbl><w:tblPr><w:tblW w:w="'.array_sum($widths).'" w:type="dxa"/><w:tblBorders><w:bottom w:val="single" w:sz="4" w:color="DEDCD8"/><w:insideH w:val="single" w:sz="4" w:color="E6E4DF"/></w:tblBorders><w:tblLayout w:type="fixed"/><w:tblCellMar><w:left w:w="100" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>';
        foreach ($widths as $w) {
            $x .= '<w:gridCol w:w="'.$w.'"/>';
        }
        $x .= '</w:tblGrid><w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>';
        foreach ($head as $i => $h) {
            $x .= $cell($h, $widths[$i], true, $right[$i] ?? false, false);
        }
        $x .= '</w:tr>';
        foreach ($rows as $n => $row) {
            $x .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>';
            foreach ($row as $i => $v) {
                $x .= $cell($v, $widths[$i], false, $right[$i] ?? false, $n % 2 === 1);
            }
            $x .= '</w:tr>';
        }

        return $x.'</w:tbl>';
    }

    private static function p(string $text, string $style): string
    {
        return '<w:p><w:pPr><w:pStyle w:val="'.$style.'"/></w:pPr><w:r><w:t xml:space="preserve">'.self::e($text).'</w:t></w:r></w:p>';
    }

    private static function footer(AnalyticsReport $r): string
    {
        $field = fn (string $code) => '<w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> '.$code.' </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>1</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:p><w:pPr><w:pStyle w:val="Muted"/><w:tabs><w:tab w:val="right" w:pos="9638"/></w:tabs></w:pPr>'
            .'<w:r><w:t xml:space="preserve">'.self::e('ByahengPabama · '.$r->title.' · '.$r->period()).'</w:t></w:r><w:r><w:tab/><w:t xml:space="preserve">Page </w:t></w:r>'.$field('PAGE').'<w:r><w:t xml:space="preserve"> of </w:t></w:r>'.$field('NUMPAGES')
            .'</w:p></w:ftr>';
    }

    private static function styles(): string
    {
        $font = '<w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'.$font.'<w:sz w:val="21"/><w:color w:val="1A1A18"/></w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="80" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Kicker"><w:name w:val="Kicker"/><w:basedOn w:val="Normal"/><w:rPr><w:b/><w:color w:val="B00000"/><w:sz w:val="17"/><w:spacing w:val="10"/></w:rPr></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:after="40"/></w:pPr><w:rPr><w:b/><w:sz w:val="44"/></w:rPr></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Subtitle"><w:name w:val="Subtitle"/><w:basedOn w:val="Normal"/><w:rPr><w:sz w:val="24"/><w:color w:val="4A4A45"/></w:rPr></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:pPr><w:keepNext/><w:spacing w:before="320" w:after="120"/><w:pBdr><w:bottom w:val="single" w:sz="8" w:space="2" w:color="B00000"/></w:pBdr><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/><w:sz w:val="27"/></w:rPr></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Muted"><w:name w:val="Muted"/><w:basedOn w:val="Normal"/><w:rPr><w:color w:val="6B6A64"/><w:sz w:val="17"/></w:rPr></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Bullet"><w:name w:val="Bullet"/><w:basedOn w:val="Normal"/><w:pPr><w:ind w:left="284" w:hanging="200"/><w:spacing w:after="40"/></w:pPr></w:style>'
            .'</w:styles>';
    }

    private static function e(string $s): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

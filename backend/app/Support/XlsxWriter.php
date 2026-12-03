<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Writes a small .xlsx workbook without a library (the reverse of
 * Spreadsheet::read): several sheets of plain cells, a few fixed styles,
 * column widths, a frozen header row, columns typed as Text so Excel keeps
 * leading zeros and long numbers (mobile, NID), and drop-down lists that
 * point at another sheet.
 *
 * A sheet is ['name' => ..., 'rows' => [[cell, ...], ...], 'widths' => [..],
 * 'text_cols' => n, 'freeze' => bool, 'lists' => [[col, "'Sheet'!$A$2:$A$9"], ...],
 * 'blank_rows' => n, 'hidden' => bool]. A cell is a string, a number, null,
 * or ['v' => value, 's' => style].
 */
class XlsxWriter
{
    // cell styles (index into cellXfs)
    public const NORMAL = 0;

    public const HEAD = 1;        // bold on grey, bordered, wrapped

    public const HEAD_REQ = 2;    // bold white on green: a required column

    public const TEXT = 3;        // Text format, bordered: where data is typed

    public const TITLE = 4;       // bold, large

    public const WRAP = 5;        // wrapped, top-aligned

    public const BOLD = 6;

    public const NOTE = 7;        // grey italic

    public const CELL = 8;        // bordered, wrapped: a table cell

    /** @param array<int, array<string, mixed>> $sheets */
    public static function write(string $path, array $sheets): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot write '.$path);
        }
        $n = count($sheets);
        $zip->addFromString('[Content_Types].xml', self::contentTypes($n));
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', self::workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels($n));
        $zip->addFromString('xl/styles.xml', self::styles());
        foreach (array_values($sheets) as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', self::sheet($sheet));
        }
        $zip->close();
    }

    public static function col(int $index): string
    {
        $s = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    /** A sheet name ready for a formula: 'তালিকা'!$A$2:$A$9 */
    public static function range(string $sheet, int $col, int $from, int $to): string
    {
        $c = self::col($col);

        return "'".str_replace("'", "''", $sheet)."'!\${$c}\${$from}:\${$c}\${$to}";
    }

    private static function esc(string $s): string
    {
        // drop characters XML 1.0 does not allow
        $s = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function contentTypes(int $n): string
    {
        $sheets = '';
        for ($i = 1; $i <= $n; $i++) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$sheets.'</Types>';
    }

    private static function workbook(array $sheets): string
    {
        $xml = '';
        foreach (array_values($sheets) as $i => $s) {
            $state = ! empty($s['hidden']) ? ' state="hidden"' : '';
            $xml .= '<sheet name="'.self::esc(mb_substr($s['name'], 0, 31)).'" sheetId="'.($i + 1).'"'.$state.' r:id="rId'.($i + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView activeTab="0"/></bookViews><sheets>'.$xml.'</sheets></workbook>';
    }

    private static function workbookRels(int $n): string
    {
        $xml = '';
        for ($i = 1; $i <= $n; $i++) {
            $xml .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $xml .= '<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$xml.'</Relationships>';
    }

    private static function styles(): string
    {
        // Nirmala UI ships with Windows and shapes Bangla correctly
        $font = fn (string $extra = '') => '<font>'.$extra.'<sz val="11"/><name val="Nirmala UI"/><family val="2"/></font>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="5">'
            .$font()
            .$font('<b/>')
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Nirmala UI"/><family val="2"/></font>'
            .'<font><b/><sz val="14"/><name val="Nirmala UI"/><family val="2"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF6B7280"/><name val="Nirmala UI"/><family val="2"/></font>'
            .'</fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE5E7EB"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF15803D"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFBFC5CE"/></left><right style="thin"><color rgb="FFBFC5CE"/></right>'
            .'<top style="thin"><color rgb="FFBFC5CE"/></top><bottom style="thin"><color rgb="FFBFC5CE"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private static function sheet(array $s): string
    {
        $rows = $s['rows'] ?? [];
        $textCols = (int) ($s['text_cols'] ?? 0);
        $blank = (int) ($s['blank_rows'] ?? 0);

        $view = '<sheetViews><sheetView workbookViewId="0"'.(empty($s['rtl']) ? '' : ' rightToLeft="1"').'>'
            .(! empty($s['freeze']) ? '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/>' : '')
            .'</sheetView></sheetViews>';

        $cols = '';
        foreach ($s['widths'] ?? [] as $i => $w) {
            $style = $i < $textCols ? ' style="'.self::TEXT.'"' : '';
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"'.$style.'/>';
        }

        $data = '';
        foreach (array_values($rows) as $r => $cells) {
            $data .= self::row($r + 1, $cells, ! empty($s['tall_head']) && $r === 0 ? 36 : null);
        }
        // empty rows already formatted as Text with borders, so typing there keeps zeros
        for ($r = count($rows) + 1; $r <= count($rows) + $blank; $r++) {
            $data .= '<row r="'.$r.'">';
            for ($c = 0; $c < $textCols; $c++) {
                $data .= '<c r="'.self::col($c).$r.'" s="'.self::TEXT.'"/>';
            }
            $data .= '</row>';
        }

        $validations = '';
        foreach ($s['lists'] ?? [] as [$col, $formula]) {
            $last = max(count($rows) + $blank, 2000);
            $c = self::col($col);
            $validations .= '<dataValidation type="list" errorStyle="warning" allowBlank="1" showInputMessage="1" showErrorMessage="1"'
                .' errorTitle="তালিকায় নেই" error="এই লেখাটি তালিকায় নেই। তবু রাখতে চাইলে Yes চাপুন।" sqref="'.$c.'2:'.$c.$last.'">'
                .'<formula1>'.self::esc($formula).'</formula1></dataValidation>';
        }
        if ($validations !== '') {
            $validations = '<dataValidations count="'.count($s['lists']).'">'.$validations.'</dataValidations>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .$view.'<sheetFormatPr defaultRowHeight="18"/>'
            .($cols !== '' ? '<cols>'.$cols.'</cols>' : '')
            .'<sheetData>'.$data.'</sheetData>'.$validations
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape"/></worksheet>';
    }

    private static function row(int $r, array $cells, ?int $height): string
    {
        $xml = '<row r="'.$r.'"'.($height ? ' ht="'.$height.'" customHeight="1"' : '').'>';
        foreach (array_values($cells) as $c => $cell) {
            $style = is_array($cell) ? (int) ($cell['s'] ?? 0) : 0;
            $value = is_array($cell) ? ($cell['v'] ?? null) : $cell;
            $ref = self::col($c).$r;
            $s = $style ? ' s="'.$style.'"' : '';
            if ($value === null || $value === '') {
                $xml .= $style ? '<c r="'.$ref.'"'.$s.'/>' : '';
            } elseif (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$ref.'"'.$s.'><v>'.$value.'</v></c>';
            } else {
                $xml .= '<c r="'.$ref.'"'.$s.' t="inlineStr"><is><t xml:space="preserve">'.self::esc((string) $value).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }
}

<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Penulis berkas .xlsx sederhana tanpa paket tambahan (hanya ekstensi zip bawaan PHP).
 * Setiap sheet adalah daftar baris. Baris pertama dicetak tebal sebagai judul kolom.
 * Angka bulat diberi format ribuan, teks disimpan apa adanya.
 */
class Xlsx
{
    /** @param  array<string, array<int, array<int, mixed>>>  $sheets  [nama sheet => baris] */
    public static function download(string $filename, array $sheets): BinaryFileResponse
    {
        $path = self::build($sheets);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** @param  array<string, array<int, array<int, mixed>>>  $sheets */
    public static function build(array $sheets): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif. Aktifkan extension=zip di php.ini.');
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Excel gagal dibuat.');
        }

        $names = [];
        $sheetXml = [];

        foreach ($sheets as $name => $rows) {
            $names[] = self::sheetName((string) $name, $names);
            $sheetXml[] = self::sheet($rows);
        }

        $count = count($names);
        $overrides = '';
        $workbookSheets = '';
        $rels = '';

        for ($i = 1; $i <= $count; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="'.self::esc($names[$i - 1]).'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$i.'.xml', $sheetXml[$i - 1]);
        }

        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $zip->addFromString('[Content_Types].xml', $head.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$overrides.'</Types>');
        $zip->addFromString('_rels/.rels', $head.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $head.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$workbookSheets.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'<Relationship Id="rId'.($count + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        // Gaya 0 biasa, 1 judul tebal, 2 angka ribuan.
        $zip->addFromString('xl/styles.xml', $head.'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->close();

        return $path;
    }

    /** @param  array<int, array<int, mixed>>  $rows */
    private static function sheet(array $rows): string
    {
        $widths = [];
        $data = '';

        foreach (array_values($rows) as $r => $row) {
            $data .= '<row r="'.($r + 1).'">';

            foreach (array_values($row) as $c => $value) {
                $ref = self::column($c).($r + 1);
                $widths[$c] = max($widths[$c] ?? 8, min(60, mb_strlen((string) $value) + 2));

                if (is_int($value) || is_float($value)) {
                    $data .= '<c r="'.$ref.'" s="2"><v>'.$value.'</v></c>';
                } elseif ($value === null || $value === '') {
                    continue;
                } else {
                    $data .= '<c r="'.$ref.'" t="inlineStr"'.($r === 0 ? ' s="1"' : '').'><is><t xml:space="preserve">'.self::esc((string) $value).'</t></is></c>';
                }
            }

            $data .= '</row>';
        }

        $cols = '';
        foreach ($widths as $c => $width) {
            $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$width.'" customWidth="1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .($cols ? '<cols>'.$cols.'</cols>' : '').'<sheetData>'.$data.'</sheetData></worksheet>';
    }

    private static function column(int $index): string
    {
        $letters = '';

        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letters = chr(65 + ($n - 1) % 26).$letters;
        }

        return $letters;
    }

    /** Nama sheet: maksimal 31 karakter, tanpa karakter terlarang, tidak boleh kembar. */
    private static function sheetName(string $name, array $taken): string
    {
        $name = trim(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $name), 0, 31)) ?: 'Sheet';
        $base = $name;

        for ($i = 2; in_array($name, $taken, true); $i++) {
            $name = mb_substr($base, 0, 28).' '.$i;
        }

        return $name;
    }

    /** Karakter kontrol dibuang karena membuat XML (dan Excel) menolak berkas. */
    private static function esc(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '';

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

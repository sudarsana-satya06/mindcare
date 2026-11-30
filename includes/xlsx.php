<?php
// Pembuat file Excel (.xlsx) sederhana TANPA library tambahan — memakai ZipArchive bawaan PHP.
// File .xlsx = zip berisi beberapa file XML. Dipakai untuk ekspor Laporan admin.

function xlsx_available(): bool { return class_exists('ZipArchive'); }

function xlsx_x(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

// Indeks kolom (0 = A) -> huruf kolom Excel
function xlsx_col(int $i): string {
    $s = '';
    for ($n = $i + 1; $n > 0; $n = intdiv($n - 1, 26)) $s = chr(65 + ($n - 1) % 26) . $s;
    return $s;
}

function xlsx_cell(int $c, int $r, $v, int $style): string {
    $ref = xlsx_col($c) . $r;
    if (is_int($v) || is_float($v)) return '<c r="' . $ref . '" s="' . $style . '"><v>' . $v . '</v></c>';
    return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_x((string)$v) . '</t></is></c>';
}

// $o: title, subtitle, note, headers (array teks; kolom pertama = teks, sisanya angka),
//     rows (array of array: [teks, int, int, ...]), totals (array: [teks, int, ...])
// Return path file sementara (hapus setelah dikirim) atau null jika gagal.
function xlsx_report(array $o): ?string {
    if (!xlsx_available()) return null;
    $nc = count($o['headers']);
    $lastCol = xlsx_col($nc - 1);
    $HEAD = 4;                       // baris header tabel
    $rowsXml = '';
    $rowsXml .= '<row r="1" ht="26" customHeight="1">' . xlsx_cell(0, 1, $o['title'], 1) . '</row>';
    $rowsXml .= '<row r="2">' . xlsx_cell(0, 2, $o['subtitle'], 2) . '</row>';

    $hx = '';
    foreach ($o['headers'] as $i => $h) $hx .= xlsx_cell($i, $HEAD, $h, $i === 0 ? 3 : 4);
    $rowsXml .= '<row r="' . $HEAD . '" ht="22" customHeight="1">' . $hx . '</row>';

    $r = $HEAD;
    foreach ($o['rows'] as $k => $row) {
        $r++; $zebra = $k % 2 === 1; $x = '';
        foreach ($row as $i => $v) $x .= xlsx_cell($i, $r, $v, $i === 0 ? ($zebra ? 7 : 5) : ($zebra ? 8 : 6));
        $rowsXml .= '<row r="' . $r . '">' . $x . '</row>';
    }
    $lastData = $r;
    $r++; $x = '';
    foreach ($o['totals'] as $i => $v) $x .= xlsx_cell($i, $r, $v, $i === 0 ? 9 : 10);
    $rowsXml .= '<row r="' . $r . '" ht="20" customHeight="1">' . $x . '</row>';
    $r += 2;
    $rowsXml .= '<row r="' . $r . '">' . xlsx_cell(0, $r, $o['note'], 2) . '</row>';

    $cols = '<col min="1" max="1" width="16" customWidth="1"/>';
    if ($nc > 1) $cols .= '<col min="2" max="' . $nc . '" width="17" customWidth="1"/>';
    $filter = $lastData > $HEAD ? '<autoFilter ref="A' . $HEAD . ':' . $lastCol . $lastData . '"/>' : '';

    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $sheet = $head . '<worksheet xmlns="' . $ns . '">'
        . '<sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="' . $HEAD . '" topLeftCell="A' . ($HEAD + 1) . '" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/><cols>' . $cols . '</cols>'
        . '<sheetData>' . $rowsXml . '</sheetData>' . $filter . '</worksheet>';

    $bd = '<left style="thin"><color rgb="FFC9D6E6"/></left><right style="thin"><color rgb="FFC9D6E6"/></right><top style="thin"><color rgb="FFC9D6E6"/></top><bottom style="thin"><color rgb="FFC9D6E6"/></bottom><diagonal/>';
    $xf = fn(int $font, int $fill, int $border, int $fmt, string $align = '') =>
        '<xf numFmtId="' . $fmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"' . ($align ? ' applyAlignment="1">' . $align . '</xf>' : '/>');
    $left = '<alignment horizontal="left" vertical="center"/>'; $ctr = '<alignment horizontal="center" vertical="center"/>';
    $styles = $head . '<styleSheet xmlns="' . $ns . '">'
        . '<fonts count="5">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="16"/><color rgb="FF1768AC"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
        . '<font><i/><sz val="10"/><color rgb="FF5A6B82"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF1768AC"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAF3FC"/><bgColor indexed="64"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFD6E8F8"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border>' . $bd . '</border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="11">'
        . $xf(0, 0, 0, 0)            // 0 default
        . $xf(2, 0, 0, 0)            // 1 judul
        . $xf(4, 0, 0, 0)            // 2 subjudul / catatan
        . $xf(1, 2, 1, 0, $left)     // 3 header kiri
        . $xf(1, 2, 1, 0, $ctr)      // 4 header angka
        . $xf(0, 0, 1, 0)            // 5 isi teks
        . $xf(0, 0, 1, 3)            // 6 isi angka
        . $xf(0, 3, 1, 0)            // 7 isi teks (selang-seling)
        . $xf(0, 3, 1, 3)            // 8 isi angka (selang-seling)
        . $xf(3, 4, 1, 0)            // 9 total teks
        . $xf(3, 4, 1, 3)            // 10 total angka
        . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $files = [
        '[Content_Types].xml' => $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => $head . '<workbook xmlns="' . $ns . '" xmlns:r="' . $rel . '"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => $styles,
        'xl/worksheets/sheet1.xml' => $sheet,
    ];

    $tmp = tempnam(sys_get_temp_dir(), 'mcx');
    if ($tmp === false) return null;
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { @unlink($tmp); return null; }
    foreach ($files as $name => $xml) $zip->addFromString($name, $xml);
    if (!$zip->close()) { @unlink($tmp); return null; }
    return $tmp;
}

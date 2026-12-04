<?php

namespace App\Services;

class XlsxSederhana
{
    /**
     * @param  array<int, string>  $judul
     * @param  array<int, array<int, string|int|float|null>>  $baris
     */
    public static function buat(string $namaSheet, array $judul, array $baris): string
    {
        $sheet = self::sheetXml($judul, $baris);
        $namaSheet = htmlspecialchars(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $namaSheet), 0, 31), ENT_XML1);

        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . $namaSheet . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF0FF"/></patternFill></fill></fills>'
                . '<borders count="1"><border/></borders>'
                . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
                . '<cellXfs count="2"><xf xfId="0"/><xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1"/></cellXfs>'
                . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
                . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    private static function sheetXml(array $judul, array $baris): string
    {
        $semua = array_merge([$judul], $baris);
        $lebar = [];
        $rows = '';

        foreach ($semua as $r => $isi) {
            $nomor = $r + 1;
            $rows .= '<row r="' . $nomor . '">';
            foreach (array_values($isi) as $c => $nilai) {
                $ref = self::kolom($c) . $nomor;
                $gaya = $r === 0 ? ' s="1"' : '';
                $lebar[$c] = max($lebar[$c] ?? 8, min(50, mb_strlen((string) $nilai) + 2));

                if ($nilai === null || $nilai === '') {
                    $rows .= '<c r="' . $ref . '"' . $gaya . '/>';
                } elseif (is_int($nilai) || is_float($nilai)) {
                    $rows .= '<c r="' . $ref . '"' . $gaya . '><v>' . $nilai . '</v></c>';
                } else {
                    $teks = htmlspecialchars(self::bersihkan((string) $nilai), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $rows .= '<c r="' . $ref . '"' . $gaya . ' t="inlineStr"><is><t xml:space="preserve">' . $teks . '</t></is></c>';
                }
            }
            $rows .= '</row>';
        }

        $cols = '';
        foreach ($lebar as $c => $w) {
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . ($cols ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $rows . '</sheetData></worksheet>';
    }

    private static function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }

        return $s;
    }

    private static function bersihkan(string $s): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';
    }

    /**
      * @param  array<string, string>  $files
     */
    private static function zip(array $files): string
    {
        $data = '';
        $pusat = '';
        $offset = 0;
        $waktu = 0;   
        $tanggal = 0x21;

        foreach ($files as $nama => $isi) {
            $crc = crc32($isi);
            $ukuran = strlen($isi);
            $kepala = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $waktu, $tanggal, $crc, $ukuran, $ukuran, strlen($nama), 0);
            $data .= $kepala . $nama . $isi;

            $pusat .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $waktu, $tanggal, $crc, $ukuran, $ukuran, strlen($nama), 0, 0, 0, 0, 0, $offset) . $nama;
            $offset += strlen($kepala) + strlen($nama) + $ukuran;
        }

        return $data . $pusat . pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), strlen($pusat), $offset, 0);
    }
}

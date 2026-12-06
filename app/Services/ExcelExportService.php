<?php

namespace App\Services;

use Illuminate\Http\Response;
use RuntimeException;
use ZipArchive;

class ExcelExportService
{
    /**
     * Build a standards-compliant Excel (.xlsx) workbook binary with styled header and auto column widths.
     *
     * @param  list<string>  $headers
     * @param  array<int, list<scalar|null>>  $rows
     */
    public function buildXlsx(string $sheetTitle, array $headers, array $rows): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'caji_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal menginisialisasi arsip Excel (.xlsx).');
        }

        $safeSheetTitle = $this->sanitizeSheetTitle($sheetTitle);

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($safeSheetTitle));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($headers, $rows));

        $zip->close();

        $binary = (string) file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary;
    }

    /**
     * Return a downloadable Excel (.xlsx) HTTP response with safe headers.
     *
     * @param  list<string>  $headers
     * @param  array<int, list<scalar|null>>  $rows
     */
    public function downloadXlsx(string $filename, string $sheetTitle, array $headers, array $rows): Response
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9\-_.]/', '-', $filename) ?: 'export.xlsx';
        if (! str_ends_with(strtolower($safeFilename), '.xlsx')) {
            $safeFilename .= '.xlsx';
        }

        $binary = $this->buildXlsx($sheetTitle, $headers, $rows);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Sanitize cell text against Excel formula injection (OWASP CWE-1236) and illegal XML control chars.
     */
    public function sanitizeCellText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = (string) $value;
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '';

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1 && ! is_numeric($text)) {
            $text = "'".$text;
        }

        return $text;
    }

    private function sanitizeSheetTitle(string $title): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', trim($title)) ?? 'Data';
        $clean = mb_substr($clean !== '' ? $clean : 'Data', 0, 31);

        return $clean !== '' ? $clean : 'Data';
    }

    private function columnLetter(int $columnIndex): string
    {
        $letter = '';
        $num = $columnIndex;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    private function escapeXml(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, list<scalar|null>>  $rows
     */
    private function buildWorksheetXml(array $headers, array $rows): string
    {
        $colCount = count($headers);
        $colWidths = [];
        for ($c = 0; $c < $colCount; $c++) {
            $headerLen = mb_strlen($headers[$c]);
            $colWidths[$c] = max(14, min(46, $headerLen + 5));
        }

        foreach ($rows as $row) {
            for ($c = 0; $c < $colCount; $c++) {
                $val = $this->sanitizeCellText($row[$c] ?? null);
                $lines = preg_split('/\r\n|\r|\n/', $val) ?: [''];
                foreach ($lines as $line) {
                    $colWidths[$c] = max($colWidths[$c], min(48, mb_strlen($line) + 4));
                }
            }
        }

        $colsXml = '<cols>';
        for ($c = 0; $c < $colCount; $c++) {
            $idx = $c + 1;
            $width = number_format((float) $colWidths[$c], 2, '.', '');
            $colsXml .= '<col min="'.$idx.'" max="'.$idx.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';

        // Header Row (Row 1, style 1 = navy fill + bold white text)
        $sheetData .= '<row r="1" ht="26" customHeight="1">';
        foreach ($headers as $c => $header) {
            $ref = $this->columnLetter($c + 1).'1';
            $escaped = $this->escapeXml($this->sanitizeCellText($header));
            $sheetData .= '<c r="'.$ref.'" t="inlineStr" s="1"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
        }
        $sheetData .= '</row>';

        // Data Rows
        $rowNum = 2;
        foreach ($rows as $row) {
            $styleId = ($rowNum % 2 === 0) ? '2' : '3';
            $sheetData .= '<row r="'.$rowNum.'">';
            for ($c = 0; $c < $colCount; $c++) {
                $ref = $this->columnLetter($c + 1).$rowNum;
                $rawValue = $row[$c] ?? null;

                if (is_int($rawValue) || is_float($rawValue)) {
                    $sheetData .= '<c r="'.$ref.'" s="'.$styleId.'"><v>'.$rawValue.'</v></c>';
                } else {
                    $escaped = $this->escapeXml($this->sanitizeCellText($rawValue));
                    $sheetData .= '<c r="'.$ref.'" t="inlineStr" s="'.$styleId.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
                }
            }
            $sheetData .= '</row>';
            $rowNum++;
        }

        $sheetData .= '</sheetData>';

        $lastCol = $this->columnLetter(max(1, $colCount));
        $lastRow = max(1, $rowNum - 1);
        $autoFilter = '<autoFilter ref="A1:'.$lastCol.$lastRow.'"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .$colsXml
            .$sheetData
            .$autoFilter
            .'<pageSetup paperSize="9" orientation="landscape"/>'
            .'</worksheet>';
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(string $sheetTitle): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$this->escapeXml($sheetTitle).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0369A1"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}

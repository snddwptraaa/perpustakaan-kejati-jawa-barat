<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class XlsxReportWriter
{
    /**
     * Create a compact XLSX workbook without loading all report rows into memory.
     *
     * @param  callable(callable(array<int, mixed>): void): void  $writeRows
     */
    public function download(string $filename, array $headings, callable $writeRows): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZIP diperlukan untuk membuat laporan XLSX.');
        }

        $workbookPath = tempnam(storage_path('app'), 'laporan-');
        $sheetPath = tempnam(storage_path('app'), 'laporan-sheet-');

        if ($workbookPath === false || $sheetPath === false) {
            throw new RuntimeException('File sementara laporan tidak dapat dibuat.');
        }

        try {
            $this->writeSheet($sheetPath, $headings, $writeRows);
            $this->createArchive($workbookPath, $sheetPath);
            @unlink($sheetPath);

            return response()->download($workbookPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            @unlink($sheetPath);
            @unlink($workbookPath);

            throw $exception;
        }
    }

    /**
     * @param  array<int, mixed>  $headings
     * @param  callable(callable(array<int, mixed>): void): void  $writeRows
     */
    private function writeSheet(string $sheetPath, array $headings, callable $writeRows): void
    {
        $handle = fopen($sheetPath, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Sheet laporan tidak dapat ditulis.');
        }

        try {
            fwrite($handle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>');
            fwrite($handle, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">');
            fwrite($handle, '<sheetPr><outlinePr summaryBelow="1" summaryRight="1"/></sheetPr>');
            fwrite($handle, '<sheetViews><sheetView workbookViewId="0"/></sheetViews>');
            fwrite($handle, '<sheetFormatPr defaultRowHeight="15"/>');
            fwrite($handle, '<sheetData>');

            $rowNumber = 1;
            $this->writeRow($handle, $rowNumber, $headings, 1);

            $appendRow = function (array $row) use ($handle, &$rowNumber): void {
                $rowNumber++;
                $this->writeRow($handle, $rowNumber, $row);
            };

            $writeRows($appendRow);

            fwrite($handle, '</sheetData>');
            fwrite($handle, '</worksheet>');
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     * @param  array<int, mixed>  $values
     */
    private function writeRow($handle, int $rowNumber, array $values, int $style = 0): void
    {
        fwrite($handle, '<row r="'.$rowNumber.'">');

        foreach (array_values($values) as $column => $value) {
            $cellReference = $this->columnName($column + 1).$rowNumber;
            $text = $this->escape((string) ($value ?? ''));
            fwrite($handle, '<c r="'.$cellReference.'" t="inlineStr"'.($style > 0 ? ' s="'.$style.'"' : '').'><is><t>'.$text.'</t></is></c>');
        }

        fwrite($handle, '</row>');
    }

    private function createArchive(string $workbookPath, string $sheetPath): void
    {
        $zip = new ZipArchive();
        $result = $zip->open($workbookPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($result !== true) {
            throw new RuntimeException('Arsip XLSX tidak dapat dibuat.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->contentTypes());
            $zip->addFromString('_rels/.rels', $this->rootRelationships());
            $zip->addFromString('xl/workbook.xml', $this->workbook());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationships());
            $zip->addFromString('xl/styles.xml', $this->styles());
            $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');
        } finally {
            $zip->close();
        }
    }

    private function columnName(int $number): string
    {
        $name = '';

        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder).$name;
            $number = intdiv($number - $remainder, 26);
        }

        return $name;
    }

    private function escape(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(): string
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

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="12000"/></bookViews>'
            .'<sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="0"/>'
            .'<fonts count="2"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF166534"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="1" borderId="0" applyFont="1" applyFill="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}

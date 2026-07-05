<?php

namespace App\Services;

use ZipArchive;

class SimpleXlsxExportService
{
    public function build(string $sheetName, array $rows): string
    {
        return $this->buildWorkbook([
            [
                'name' => $sheetName,
                'rows' => $rows,
            ],
        ]);
    }

    public function buildWorkbook(array $sheets): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();

        $normalizedSheets = collect($sheets)
            ->values()
            ->map(function (array $sheet): array {
                $rows = $sheet['rows'] ?? [];

                return [
                    'name' => $sheet['name'] ?? 'Sheet',
                    'rows' => $rows,
                    'columnWidths' => $sheet['columnWidths'] ?? $this->guessColumnWidths($rows),
                ];
            })
            ->all();

        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml($normalizedSheets));

        foreach ($normalizedSheets as $index => $sheet) {
            $zip->addFromString(
                'xl/worksheets/sheet' . ($index + 1) . '.xml',
                $this->sheetXml($sheet['rows'], $sheet['columnWidths']),
            );
        }

        $zip->close();

        $binary = file_get_contents($tempFile) ?: '';
        @unlink($tempFile);

        return $binary;
    }

    private function contentTypesXml(int $sheetCount): string
    {
        $worksheetOverrides = collect(range(1, $sheetCount))
            ->map(fn (int $index): string => '<Override PartName="/xl/worksheets/sheet' . $index . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>')
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $worksheetOverrides
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(array $sheets): string
    {
        $sheetXml = collect($sheets)
            ->values()
            ->map(function (array $sheet, int $index): string {
                $escapedSheetName = htmlspecialchars(mb_substr($sheet['name'], 0, 31), ENT_XML1);
                $sheetId = $index + 1;

                return '<sheet name="' . $escapedSheetName . '" sheetId="' . $sheetId . '" r:id="rId' . $sheetId . '"/>';
            })
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . $sheetXml
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(array $sheets): string
    {
        $relationships = collect($sheets)
            ->values()
            ->map(function (array $sheet, int $index): string {
                $sheetId = $index + 1;

                return '<Relationship Id="rId' . $sheetId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheetId . '.xml"/>';
            })
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $relationships
            . '</Relationships>';
    }

    private function sheetXml(array $rows, array $columnWidths = []): string
    {
        $sheetRows = collect($rows)
            ->map(function (array $row, int $rowIndex): string {
                $cells = collect($row)
                    ->values()
                    ->map(function ($value, int $columnIndex) use ($rowIndex): string {
                        $cellRef = $this->columnName($columnIndex) . ($rowIndex + 1);
                        $escaped = htmlspecialchars((string) $value, ENT_XML1);

                        return '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
                    })
                    ->implode('');

                return '<row r="' . ($rowIndex + 1) . '">' . $cells . '</row>';
            })
            ->implode('');

        $cols = collect($columnWidths)
            ->values()
            ->map(function (int $width, int $index): string {
                $columnIndex = $index + 1;

                return '<col min="' . $columnIndex . '" max="' . $columnIndex . '" width="' . $width . '" customWidth="1"/>';
            })
            ->implode('');

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . ($cols !== '' ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>'
            . $sheetRows
            . '</sheetData>'
            . '</worksheet>';
    }

    private function guessColumnWidths(array $rows): array
    {
        $maxColumns = max(1, collect($rows)->map(fn (array $row): int => count($row))->max());

        return collect(range(0, $maxColumns - 1))
            ->map(function (int $columnIndex) use ($rows): int {
                $maxLength = collect($rows)
                    ->map(fn (array $row): int => mb_strlen((string) ($row[$columnIndex] ?? '')))
                    ->max();

                return max(12, min(42, ($maxLength ?? 0) + 2));
            })
            ->all();
    }

    private function columnName(int $index): string
    {
        $name = '';
        $column = $index + 1;

        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $column = intdiv($column - 1, 26);
        }

        return $name;
    }
}

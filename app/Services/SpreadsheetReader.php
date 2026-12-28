<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpreadsheetReader
{
    /**
     * Read all rows from an uploaded .xlsx, .xls, or .csv file into a 0-indexed array.
     */
    public static function readRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');

        if (in_array($ext, ['csv', 'txt'], true)) {
            $reader = new Csv();
            $reader->setReadDataOnly(true);
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter(self::detectCsvDelimiter($path));
            $spreadsheet = $reader->load($path);
        } else {
            $reader = IOFactory::createReaderForFile($path);
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }
            $spreadsheet = $reader->load($path);
        }

        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray(null, true, false, false);

        // Strip UTF-8 BOM from cell A1 if present
        if (isset($rows[0][0]) && is_string($rows[0][0])) {
            $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
        }

        return $rows;
    }

    /**
     * Detect CSV delimiter (comma, semicolon, or tab) from the first few non-empty lines.
     */
    public static function detectCsvDelimiter(string $path): string
    {
        $candidates = [',' => 0, ';' => 0, "\t" => 0];
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            return ',';
        }

        $checked = 0;
        while (($line = fgets($handle)) !== false && $checked < 5) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            foreach (array_keys($candidates) as $delim) {
                $candidates[$delim] += substr_count($trimmed, $delim);
            }
            $checked++;
        }
        fclose($handle);

        arsort($candidates);
        $best = array_key_first($candidates);

        return ($best !== null && $candidates[$best] > 0) ? $best : ',';
    }

    /**
     * Normalize header string for flexible matching.
     */
    public static function normalizeHeader(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        $clean = strtolower(trim($value));
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $clean);
        return trim((string) $clean);
    }

    /**
     * Locate the header row within the first $maxScan rows using alias definitions.
     *
     * @param array $rows
     * @param array<string, array<int, string>> $aliasMap canonicalKey => [normalized aliases...]
     * @param int $minMatches
     * @param int $maxScan
     * @return array{row_index: int, columns: array<string, int>}|null
     */
    public static function detectHeaderRow(array $rows, array $aliasMap, int $minMatches = 2, int $maxScan = 15): ?array
    {
        $normalizedLookup = [];
        foreach ($aliasMap as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                $normalizedLookup[self::normalizeHeader($alias)] = $canonical;
            }
        }

        $limit = min(count($rows), $maxScan);
        $bestMatch = null;
        $bestCount = 0;

        for ($r = 0; $r < $limit; $r++) {
            $columns = [];
            foreach ($rows[$r] as $colIdx => $cell) {
                if ($cell === null || $cell === '') {
                    continue;
                }
                $norm = self::normalizeHeader((string) $cell);
                if ($norm !== '' && isset($normalizedLookup[$norm])) {
                    $canonical = $normalizedLookup[$norm];
                    if (!isset($columns[$canonical])) {
                        $columns[$canonical] = (int) $colIdx;
                    }
                }
            }

            if (count($columns) >= $minMatches && count($columns) > $bestCount) {
                $bestCount = count($columns);
                $bestMatch = [
                    'row_index' => $r,
                    'columns' => $columns,
                ];
            }
        }

        return $bestMatch;
    }

    /**
     * Extract trimmed string cell safely.
     */
    public static function cell(array $row, ?int $index): ?string
    {
        if ($index === null || !array_key_exists($index, $row) || $row[$index] === null) {
            return null;
        }
        $val = trim((string) $row[$index]);
        return $val === '' ? null : $val;
    }

    /**
     * Stream a downloadable template in .xlsx or .csv format.
     */
    public static function downloadTemplate(string $baseFilename, array $headers, array $sampleRows, string $format = 'xlsx'): StreamedResponse
    {
        $format = strtolower($format);
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers, $sampleRows) {
                $out = fopen('php://output', 'wb');
                // UTF-8 BOM for Microsoft Excel compatibility
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headers);
                foreach ($sampleRows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, "{$baseFilename}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        return response()->streamDownload(function () use ($headers, $sampleRows) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template Import');

            $sheet->fromArray($headers, null, 'A1');
            if (!empty($sampleRows)) {
                $sheet->fromArray($sampleRows, null, 'A2');
            }

            $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
            $headerRange = "A1:{$lastCol}1";
            $sheet->getStyle($headerRange)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(24);
            $sheet->freezePane('A2');

            for ($i = 1; $i <= count($headers); $i++) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, "{$baseFilename}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CsvTransferService
{
    private const MAX_IMPORT_ROWS = 5000;

    /**
     * Sanitize cell text to prevent CSV/spreadsheet formula injection (OWASP CWE-1236).
     */
    public function sanitizeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = (string) $value;
        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1 && ! is_numeric($text)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Stream a UTF-8 BOM CSV file download compatible with Excel and re-import.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<scalar|null>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9\-_.]/', '-', $filename) ?: 'export.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map(fn (string $header): string => $this->sanitizeCsvCell($header), $headers));

            foreach ($rows as $row) {
                fputcsv($handle, array_map(
                    fn (mixed $value): string => $this->sanitizeCsvCell($value),
                    $row
                ));
            }

            fclose($handle);
        }, $safeFilename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Parse an uploaded CSV file with automatic delimiter and header-alias normalization.
     *
     * @param  array<string, string>  $headerAliases  Normalized lowercase header => canonical key
     * @return array{rows: list<array{line: int, data: array<string, string>}>, error: ?string}
     */
    public function readCsvFile(UploadedFile $file, array $headerAliases): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            return ['rows' => [], 'error' => 'File CSV tidak dapat dibaca.'];
        }

        $handle = fopen($realPath, 'rb');
        if ($handle === false) {
            return ['rows' => [], 'error' => 'Gagal membuka file CSV yang diunggah.'];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return ['rows' => [], 'error' => 'File CSV kosong dan tidak memiliki baris header.'];
        }

        $firstLineClean = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
        $delimiter = $this->detectDelimiter($firstLineClean);

        rewind($handle);
        $rawHeaders = fgetcsv($handle, 0, $delimiter);
        if (! is_array($rawHeaders) || $rawHeaders === []) {
            fclose($handle);

            return ['rows' => [], 'error' => 'Header kolom CSV tidak valid.'];
        }

        $columnMap = [];
        foreach ($rawHeaders as $index => $headerLabel) {
            $cleaned = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headerLabel) ?? (string) $headerLabel;
            $normalized = strtolower(trim($cleaned));
            if ($normalized !== '' && isset($headerAliases[$normalized])) {
                $columnMap[$index] = $headerAliases[$normalized];
            }
        }

        if ($columnMap === []) {
            fclose($handle);

            return [
                'rows' => [],
                'error' => 'Header kolom CSV tidak dikenali. Silakan gunakan file hasil Export atau Template CSV yang disediakan.',
            ];
        }

        $rows = [];
        $lineNumber = 1;

        while (($rawRow = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;

            if (count($rows) >= self::MAX_IMPORT_ROWS) {
                fclose($handle);

                return [
                    'rows' => [],
                    'error' => 'Jumlah baris melebihi batas maksimum '.self::MAX_IMPORT_ROWS.' baris per impor.',
                ];
            }

            if (! is_array($rawRow)) {
                continue;
            }

            $hasAnyContent = false;
            foreach ($rawRow as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasAnyContent = true;
                    break;
                }
            }

            if (! $hasAnyContent) {
                continue;
            }

            $mapped = [];
            foreach ($columnMap as $index => $canonicalKey) {
                $mapped[$canonicalKey] = trim((string) ($rawRow[$index] ?? ''));
            }

            $rows[] = [
                'line' => $lineNumber,
                'data' => $mapped,
            ];
        }

        fclose($handle);

        if ($rows === []) {
            return ['rows' => [], 'error' => 'File CSV tidak memiliki baris data untuk diimpor.'];
        }

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * Parse flexible date strings (Y-m-d, d/m/Y, d-m-Y, etc.) into Y-m-d or null.
     */
    public function parseFlexibleDate(?string $value): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $trimmed);
                if ($parsed !== false && $parsed->format($format) === $trimmed) {
                    return $parsed->format('Y-m-d');
                }
            } catch (Throwable) {
                // Continue trying other formats
            }
        }

        try {
            return Carbon::parse($trimmed)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Detect the most likely delimiter in the CSV header line.
     */
    private function detectDelimiter(string $headerLine): string
    {
        $candidates = [
            ',' => substr_count($headerLine, ','),
            ';' => substr_count($headerLine, ';'),
            "\t" => substr_count($headerLine, "\t"),
        ];

        arsort($candidates);
        $topDelimiter = array_key_first($candidates);

        return ($topDelimiter !== null && $candidates[$topDelimiter] > 0) ? $topDelimiter : ',';
    }
}

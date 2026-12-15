<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportService
{
    /**
     * Mark a value as strict Excel text (prevents scientific notation and preserves leading zeros).
     * Use for Bank Account Numbers, Phone Numbers, PF UAN, and UTR / Payment References.
     */
    public static function asText(mixed $value): array
    {
        return ['__csv_text' => $value === null ? '' : trim((string) $value)];
    }

    /**
     * Stream a UTF-8 BOM CSV file directly to the browser.
     *
     * @param  string               $filename Base filename (with or without .csv extension)
     * @param  array<int, string>   $headers  Column header row
     * @param  iterable<int, array> $rows     Data rows
     */
    public function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $safeName = preg_replace('/[^A-Za-z0-9_\-.]/', '_', $filename) ?: 'export';
        if (!str_ends_with(strtolower($safeName), '.csv')) {
            $safeName .= '.csv';
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');

            // Write UTF-8 BOM so Microsoft Excel renders Unicode characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                $formattedRow = array_map(fn($cell) => $this->formatCell($cell), $row);
                fputcsv($handle, $formattedRow);
            }

            fclose($handle);
        }, $safeName, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            'Pragma'              => 'no-cache',
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
        ]);
    }

    private function formatCell(mixed $cell): string
    {
        // Preserve leading zeros and prevent scientific notation in Excel / Google Sheets
        if (is_array($cell) && array_key_exists('__csv_text', $cell)) {
            $raw = str_replace(["\r", "\n", '"'], [' ', ' ', ''], $cell['__csv_text']);
            return $raw === '' ? '' : '="' . $raw . '"';
        }

        if ($cell === null) {
            return '';
        }

        $value = (string) $cell;

        if ($value === '') {
            return '';
        }

        // Neutralize spreadsheet formula injection on untrusted text (allow legitimate negative numbers)
        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        if ($firstChar === '-' && !is_numeric($value)) {
            return "'" . $value;
        }

        return $value;
    }
}
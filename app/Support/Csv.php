<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * Download rows as a CSV file that spreadsheet apps open correctly.
     *
     * @param  list<string>  $header
     * @param  iterable<list<int|string>>  $rows
     */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            // Without a byte order mark, Excel misreads Myanmar text.
            fwrite($output, "\u{FEFF}");
            fputcsv($output, $header, escape: '');

            foreach ($rows as $row) {
                fputcsv($output, array_map(self::cell(...), $row), escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Format integer pyas as a plain number, e.g. 139050 → "1390.50".
     */
    public static function amount(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Quote text that a spreadsheet would run as a formula.
     */
    protected static function cell(int|string $value): int|string
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'{$value}" : $value;
    }
}

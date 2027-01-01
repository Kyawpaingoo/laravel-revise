<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\ErrorCell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Writes and reads .xlsx workbooks.
 *
 * @phpstan-type CellValue bool|int|float|string|CarbonInterface|null
 * @phpstan-type ExcelSheet array{name: string, header: list<string>, rows: iterable<list<CellValue>>}
 */
class Excel
{
    public const int MAX_IMPORT_ROWS = 1000;

    /**
     * Download a workbook with the given sheets.
     *
     * Whole numbers and text are written as they are, decimals as amounts, and
     * dates in the store's time zone. Text never runs as a formula.
     *
     * @param  non-empty-list<ExcelSheet>  $sheets
     */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheets): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            $writer = new Writer;
            $writer->openToStream($output);

            foreach ($sheets as $index => ['name' => $name, 'header' => $header, 'rows' => $rows]) {
                $sheet = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName($name);
                $sheet->setSheetView(new SheetView(freezeRow: 2));

                foreach ($header as $column => $title) {
                    $sheet->setColumnWidth(max(18, mb_strlen($title) + 4), $column + 1);
                }

                $writer->addRow(Row::fromValuesWithStyle($header, new Style(fontBold: true), detectFormulas: false));

                foreach ($rows as $row) {
                    $writer->addRow(new Row(array_map(self::cell(...), $row)));
                }
            }

            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Convert integer pyas to an amount in kyat.
     */
    public static function amount(int $cents): float
    {
        return $cents / 100;
    }

    /**
     * Read the first sheet of an uploaded workbook, by row number. Every row
     * has all the given columns; empty rows and other columns are left out.
     *
     * @param  array<string, string>  $columns  Heading by column key.
     * @param  list<string>  $required  Keys of the columns that must be there.
     * @return array<int, array<string, string|null>>
     *
     * @throws ValidationException
     */
    public static function readUpload(string $path, array $columns, array $required): array
    {
        $reader = new Reader(new ReaderOptions(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $errors = new ImportErrors;
        $positions = null;
        $rows = [];

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $number => $row) {
                    if ($positions === null) {
                        $positions = self::columnPositions($row, $columns, $required);

                        continue;
                    }

                    $values = [];

                    foreach ($positions as $key => $position) {
                        $cell = $position === null ? null : ($row->cells[$position] ?? null);
                        $values[$key] = self::text($cell);

                        if ($cell instanceof ErrorCell || $cell instanceof DateTimeCell) {
                            $errors->add((int) $number, __('":column" contains a date or an error. Format the cell as text and enter it again.', ['column' => $columns[$key]]));
                        }
                    }

                    if (array_filter($values, fn (?string $value): bool => $value !== null) === []) {
                        continue;
                    }

                    $rows[(int) $number] = $values;

                    if (count($rows) > self::MAX_IMPORT_ROWS) {
                        throw ValidationException::withMessages([
                            'file' => __('The file has more than :max rows. Split it into smaller files.', ['max' => self::MAX_IMPORT_ROWS]),
                        ]);
                    }
                }

                break;
            }
        } catch (OpenSpoutException) {
            throw ValidationException::withMessages([
                'file' => __('The file could not be read. Save it as an Excel workbook (.xlsx) without a password.'),
            ]);
        } finally {
            $reader->close();
        }

        $errors->throwIfAny();

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => __('The first sheet has no rows to import.')]);
        }

        return $rows;
    }

    /**
     * Find where each column is by its heading, in any order and letter case.
     *
     * @param  array<string, string>  $columns
     * @param  list<string>  $required
     * @return array<string, int|null>
     *
     * @throws ValidationException
     */
    protected static function columnPositions(Row $header, array $columns, array $required): array
    {
        $headings = array_map(fn (Cell $cell): string => Str::lower(self::text($cell) ?? ''), $header->cells);
        $positions = [];

        foreach ($columns as $key => $heading) {
            $position = array_search(Str::lower($heading), $headings, true);
            $positions[$key] = $position === false ? null : $position;
        }

        $missing = array_filter($required, fn (string $key): bool => $positions[$key] === null);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => __('The first row must contain these headings, which are missing: :columns. Start from the sample file.', [
                    'columns' => implode(', ', array_map(fn (string $key): string => $columns[$key], $missing)),
                ]),
            ]);
        }

        return $positions;
    }

    /**
     * Get what a cell shows as trimmed text, or null when it is empty.
     */
    protected static function text(?Cell $cell): ?string
    {
        $value = $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell?->getValue();

        $text = match (true) {
            is_bool($value) => $value ? 'Yes' : 'No',
            // Avoids binary noise, e.g. 19.99 stored as 19.989999999999998.
            is_float($value) => rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.'),
            is_int($value), is_string($value) => Str::trim(str_replace("\0", '', mb_scrub((string) $value))),
            default => '',
        };

        return $text === '' ? null : $text;
    }

    protected static function cell(bool|int|float|string|CarbonInterface|null $value): Cell
    {
        return match (true) {
            is_bool($value) => Cell::fromValue($value ? 'Yes' : 'No'),
            is_float($value) => Cell::fromValue($value, new Style(format: '#,##0.00')),
            $value instanceof CarbonInterface => Cell::fromValue(
                $value->toImmutable()->setTimezone(config()->string('shop.timezone')),
                new Style(format: 'yyyy-mm-dd hh:mm'),
            ),
            default => Cell::fromValue($value, detectFormulas: false),
        };
    }
}

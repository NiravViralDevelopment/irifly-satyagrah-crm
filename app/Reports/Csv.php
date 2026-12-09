<?php

namespace App\Reports;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV downloads that open cleanly in Excel: UTF-8 with a byte order mark,
 * money in rupees with two decimals, and no cell that Excel would run as a
 * formula.
 */
final class Csv
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int>>  $rows
     */
    public static function download(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), ',', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Paise as rupees with two decimals, "125000.50". */
    public static function rupees(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $abs = abs($paise);

        return $sign.intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "Unit 12, Lakeview A wing", or the name alone. */
    public static function unit(?string $number, string $name): string
    {
        $number = trim((string) $number);

        return $number === '' ? $name : "Unit {$number}, {$name}";
    }

    /**
     * Text a spreadsheet would treat as a formula gets a leading apostrophe,
     * so a customer named "=HYPERLINK(...)" stays a name.
     */
    public static function cell(string|int $value): string|int
    {
        if (is_int($value)) {
            return $value;
        }

        return $value !== '' && str_contains("=+-@\t\r", $value[0]) && ! is_numeric($value) ? "'".$value : $value;
    }
}

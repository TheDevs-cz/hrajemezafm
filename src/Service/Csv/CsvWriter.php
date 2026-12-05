<?php

declare(strict_types=1);

namespace App\Service\Csv;

/**
 * CSV for Czech Excel: UTF-8 with BOM, semicolon separator.
 */
final class CsvWriter
{
    private const string BOM = "\u{FEFF}";

    /**
     * @param list<string>                          $header
     * @param iterable<list<string|int|float|null>> $rows
     */
    public static function write(array $header, iterable $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        \assert(false !== $stream);

        fputcsv($stream, $header, ';', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::neutralizeFormula(...), $row), ';', '"', '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return self::BOM.$csv;
    }

    /**
     * Player-entered text such as „=HYPERLINK(…)“ must not run as a formula in Excel.
     */
    private static function neutralizeFormula(string|int|float|null $value): string|int|float|null
    {
        if (\is_string($value) && '' !== $value && \in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Csv;

use App\Service\Csv\CsvWriter;
use PHPUnit\Framework\TestCase;

final class CsvWriterTest extends TestCase
{
    public function testWritesExcelFriendlyCsvAndNeutralisesFormulas(): void
    {
        $csv = CsvWriter::write(['Přezdívka', 'Věk'], [['=HYPERLINK("x")', 16], ['Lipina; "07"', null], ['-1', -1]]);

        self::assertSame(
            "\u{FEFF}Přezdívka;Věk\n\"'=HYPERLINK(\"\"x\"\")\";16\n\"Lipina; \"\"07\"\"\";\n'-1;-1\n",
            $csv,
        );
    }
}

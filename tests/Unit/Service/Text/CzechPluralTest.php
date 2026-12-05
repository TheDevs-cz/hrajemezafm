<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Text;

use App\Service\Text\CzechPlural;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CzechPluralTest extends TestCase
{
    #[TestWith([0, '0 hráčů'])]
    #[TestWith([1, '1 hráč'])]
    #[TestWith([2, '2 hráči'])]
    #[TestWith([4, '4 hráči'])]
    #[TestWith([5, '5 hráčů'])]
    #[TestWith([22, '22 hráčů'])]
    public function testPicksTheForm(int $count, string $expected): void
    {
        self::assertSame($expected, CzechPlural::choose($count, '{n} hráč', '{n} hráči', '{n} hráčů'));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Payment;

use App\Exception\InvalidPaymentAccount;
use App\Exception\PaymentAccountRequired;
use App\Service\Payment\BankAccount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BankAccountTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function validAccounts(): iterable
    {
        // The example account of the Czech National Bank's IBAN documentation.
        yield 'domestic with prefix' => ['19-2000145399/0800', '19-2000145399/0800', 'CZ6508000000192000145399'];
        yield 'domestic with spaces' => [' 19 - 2000145399 / 0800 ', '19-2000145399/0800', 'CZ6508000000192000145399'];
        yield 'IBAN' => ['CZ6508000000192000145399', 'CZ65 0800 0000 1920 0014 5399', 'CZ6508000000192000145399'];
        yield 'IBAN grouped, lower case' => ['cz65 0800 0000 1920 0014 5399', 'CZ65 0800 0000 1920 0014 5399', 'CZ6508000000192000145399'];
        yield 'domestic without prefix' => ['2000145399/0800', '2000145399/0800', 'CZ7908000000002000145399'];
        yield 'zero prefix is dropped' => ['000000-123456789/0100', '123456789/0100', 'CZ1801000000000123456789'];
    }

    #[DataProvider('validAccounts')]
    public function testParsesAndConvertsToIban(string $input, string $display, string $iban): void
    {
        $account = BankAccount::parse($input);

        self::assertSame($display, $account->display);
        self::assertSame($iban, $account->iban);
        self::assertSame(1, self::mod97(substr($iban, 4).'1235'.substr($iban, 2, 2)), 'The IBAN passes the mod-97 check.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAccounts(): iterable
    {
        yield 'missing bank code' => ['123456789'];
        yield 'short bank code' => ['123456789/080'];
        yield 'letters' => ['12345abc/0800'];
        yield 'prefix too long' => ['1234567-123456789/0800'];
        yield 'number too long' => ['12345678901/0800'];
        yield 'zero number' => ['0/0800'];
        yield 'IBAN with a typo' => ['CZ6508000000192000145398'];
        yield 'foreign IBAN' => ['SK3112000000198742637541'];
        yield 'IBAN too short' => ['CZ650800000019200014539'];
    }

    #[DataProvider('invalidAccounts')]
    public function testRejectsInvalidAccounts(string $input): void
    {
        $this->expectException(InvalidPaymentAccount::class);

        BankAccount::parse($input);
    }

    public function testEmptyAccountIsRequired(): void
    {
        $this->expectException(PaymentAccountRequired::class);
        $this->expectExceptionMessage('Vyplň číslo účtu.');

        BankAccount::parse('   ');
    }

    public function testTryParseIgnoresMissingOrBrokenValues(): void
    {
        self::assertNull(BankAccount::tryParse(null));
        self::assertNull(BankAccount::tryParse('nesmysl'));
        self::assertSame('CZ6508000000192000145399', BankAccount::tryParse('19-2000145399/0800')?->iban);
    }

    private static function mod97(string $digits): int
    {
        $remainder = 0;
        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return $remainder;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Payment;

use App\Service\Payment\BankAccount;
use App\Service\Payment\Spayd;
use PHPUnit\Framework\TestCase;

final class SpaydTest extends TestCase
{
    public function testPaymentWithMessage(): void
    {
        self::assertSame(
            'SPD*1.0*ACC:CZ6508000000192000145399*AM:350.00*CC:CZK*X-VS:12*MSG:Rysi Zluva 5 3',
            Spayd::payment(BankAccount::parse('19-2000145399/0800'), 350, 12, ' Rysí*Žluva 5 % 3 '),
        );
    }

    public function testMessageIsOptionalAndLimitedTo60Characters(): void
    {
        $account = BankAccount::parse('CZ6508000000192000145399');

        self::assertSame('SPD*1.0*ACC:CZ6508000000192000145399*AM:1200.00*CC:CZK*X-VS:7', Spayd::payment($account, 1200, 7));
        self::assertSame('SPD*1.0*ACC:CZ6508000000192000145399*AM:350.00*CC:CZK*X-VS:7', Spayd::payment($account, 350, 7, ' * '));
        self::assertStringEndsWith('*MSG:'.str_repeat('x', 60), Spayd::payment($account, 350, 7, str_repeat('x', 80)));
    }
}

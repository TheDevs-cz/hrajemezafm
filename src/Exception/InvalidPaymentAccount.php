<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidPaymentAccount extends DomainError
{
    public function __construct()
    {
        parent::__construct('Zkontroluj číslo účtu. Zadej ho ve tvaru 123456789/0800 (případně s předčíslím 19-123456789/0800), nebo jako IBAN začínající CZ.');
    }
}

<?php

declare(strict_types=1);

namespace App\Exception;

final class PaymentAccountRequired extends DomainError
{
    public function __construct()
    {
        parent::__construct('Vyplň číslo účtu.');
    }
}

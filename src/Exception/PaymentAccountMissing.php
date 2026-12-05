<?php

declare(strict_types=1);

namespace App\Exception;

final class PaymentAccountMissing extends DomainError
{
    public function __construct()
    {
        parent::__construct('Nejdřív ulož číslo účtu, bez něj hráčům nemáme co poslat.');
    }
}

<?php

declare(strict_types=1);

namespace App\Exception;

final class CompetitionNotDrawn extends DomainError
{
    public function __construct()
    {
        parent::__construct('Nejdřív je potřeba rozlosovat skupiny (záložka Losování).');
    }
}

<?php

declare(strict_types=1);

namespace App\Exception;

final class CompetitionAlreadyDrawn extends DomainError
{
    public function __construct()
    {
        parent::__construct('Skupiny už jsou rozlosované.');
    }
}

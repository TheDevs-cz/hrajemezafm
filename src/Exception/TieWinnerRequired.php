<?php

declare(strict_types=1);

namespace App\Exception;

final class TieWinnerRequired extends DomainError
{
    public function __construct()
    {
        parent::__construct('Při remíze vyber, kdo vyhrál prodloužení nebo penalty.');
    }
}

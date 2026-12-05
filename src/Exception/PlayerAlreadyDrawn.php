<?php

declare(strict_types=1);

namespace App\Exception;

final class PlayerAlreadyDrawn extends DomainError
{
    public function __construct()
    {
        parent::__construct('Hráč už je rozlosovaný. Nejdřív zruš losování, nebo mu jen změň tým.');
    }
}

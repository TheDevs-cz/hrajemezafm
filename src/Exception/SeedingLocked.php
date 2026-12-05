<?php

declare(strict_types=1);

namespace App\Exception;

final class SeedingLocked extends DomainError
{
    public function __construct()
    {
        parent::__construct('Nasazení jde měnit jen před losováním. Nejdřív zruš losování.');
    }
}

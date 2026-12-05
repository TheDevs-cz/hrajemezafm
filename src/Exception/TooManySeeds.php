<?php

declare(strict_types=1);

namespace App\Exception;

final class TooManySeeds extends DomainError
{
    public function __construct()
    {
        parent::__construct('Nasazení můžou být maximálně 4 hráči (jeden do každé skupiny).');
    }
}

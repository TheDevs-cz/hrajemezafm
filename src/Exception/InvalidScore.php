<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidScore extends DomainError
{
    public function __construct()
    {
        parent::__construct('Zadej skóre obou hráčů.');
    }
}

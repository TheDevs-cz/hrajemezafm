<?php

declare(strict_types=1);

namespace App\Exception;

final class NameRequired extends DomainError
{
    public function __construct()
    {
        parent::__construct('Vyplň jméno a příjmení.');
    }
}

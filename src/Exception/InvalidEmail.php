<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidEmail extends DomainError
{
    public function __construct()
    {
        parent::__construct('Zkontroluj e-mail.');
    }
}

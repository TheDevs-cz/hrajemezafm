<?php

declare(strict_types=1);

namespace App\Exception;

final class EmailAlreadyRegistered extends DomainError
{
    public function __construct()
    {
        parent::__construct('Tento e-mail už je přihlášený. Hrát se dá jen jedna hra.');
    }
}

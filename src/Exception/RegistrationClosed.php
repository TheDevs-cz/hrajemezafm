<?php

declare(strict_types=1);

namespace App\Exception;

final class RegistrationClosed extends DomainError
{
    public function __construct()
    {
        parent::__construct('Registrace je teď uzavřená.');
    }
}

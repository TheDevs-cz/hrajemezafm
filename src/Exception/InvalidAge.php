<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidAge extends DomainError
{
    public function __construct()
    {
        parent::__construct('Zkontroluj věk.');
    }
}

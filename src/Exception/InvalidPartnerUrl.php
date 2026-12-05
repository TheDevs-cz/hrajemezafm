<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidPartnerUrl extends DomainError
{
    public function __construct()
    {
        parent::__construct('Zkontroluj adresu webu partnera.');
    }
}

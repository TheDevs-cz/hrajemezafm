<?php

declare(strict_types=1);

namespace App\Exception;

final class PartnerNameRequired extends DomainError
{
    public function __construct()
    {
        parent::__construct('Vyplň název partnera.');
    }
}

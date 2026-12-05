<?php

declare(strict_types=1);

namespace App\Exception;

final class PartnerNotFound extends DomainError
{
    public function __construct()
    {
        parent::__construct('Partner nebyl nalezen.');
    }
}

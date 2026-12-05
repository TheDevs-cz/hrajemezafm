<?php

declare(strict_types=1);

namespace App\Exception;

final class CompetitionFull extends DomainError
{
    public function __construct()
    {
        parent::__construct('Tahle soutěž je už plná.');
    }
}

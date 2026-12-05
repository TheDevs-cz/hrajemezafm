<?php

declare(strict_types=1);

namespace App\Exception;

final class BracketMatchNotReady extends DomainError
{
    public function __construct()
    {
        parent::__construct('Tenhle zápas ještě nemá oba hráče.');
    }
}

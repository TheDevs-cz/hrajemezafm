<?php

declare(strict_types=1);

namespace App\Exception;

final class TeamTaken extends DomainError
{
    public function __construct()
    {
        parent::__construct('Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.');
    }
}

<?php

declare(strict_types=1);

namespace App\Exception;

final class TeamNotInCompetition extends DomainError
{
    public function __construct()
    {
        parent::__construct('Tenhle tým v soutěži není, vyber prosím jiný.');
    }
}

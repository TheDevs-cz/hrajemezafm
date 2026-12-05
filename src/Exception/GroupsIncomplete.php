<?php

declare(strict_types=1);

namespace App\Exception;

use App\Service\Text\CzechPlural;

final class GroupsIncomplete extends DomainError
{
    public function __construct(int $missingResults)
    {
        parent::__construct(CzechPlural::choose(
            $missingResults,
            'Zbývá zapsat {n} zápas.',
            'Zbývají zapsat {n} zápasy.',
            'Zbývá zapsat {n} zápasů.',
        ));
    }
}

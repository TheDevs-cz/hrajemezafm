<?php

declare(strict_types=1);

namespace App\Exception;

final class GroupsNotClosed extends DomainError
{
    public function __construct()
    {
        parent::__construct('Nejdřív uzavři skupiny (záložka Výsledky).');
    }
}

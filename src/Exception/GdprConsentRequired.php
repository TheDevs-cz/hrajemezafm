<?php

declare(strict_types=1);

namespace App\Exception;

final class GdprConsentRequired extends DomainError
{
    public function __construct()
    {
        parent::__construct('Potvrď souhlas se zpracováním osobních údajů.');
    }
}

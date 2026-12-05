<?php

declare(strict_types=1);

namespace App\Exception;

final class ParentalConsentRequired extends DomainError
{
    public function __construct()
    {
        parent::__construct('Hráči do 18 let potřebují souhlas rodiče, zaškrtni ho prosím.');
    }
}

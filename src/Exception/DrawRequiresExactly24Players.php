<?php

declare(strict_types=1);

namespace App\Exception;

final class DrawRequiresExactly24Players extends DomainError
{
    public function __construct()
    {
        parent::__construct('Losovat jde, až bude přihlášeno přesně 24 hráčů.');
    }
}

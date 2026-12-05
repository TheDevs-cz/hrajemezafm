<?php

declare(strict_types=1);

namespace App\Exception;

final class NicknameRequired extends DomainError
{
    public static function forRegistration(): self
    {
        return new self('Vyplň přezdívku (PSN).');
    }

    public static function forAdmin(): self
    {
        return new self('Přezdívka nesmí být prázdná.');
    }
}

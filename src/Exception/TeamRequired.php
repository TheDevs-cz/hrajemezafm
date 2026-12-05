<?php

declare(strict_types=1);

namespace App\Exception;

final class TeamRequired extends DomainError
{
    public static function forRegistration(): self
    {
        return new self('Vyber tým, za který chceš hrát.');
    }

    public static function forAdmin(): self
    {
        return new self('Vyber tým.');
    }
}

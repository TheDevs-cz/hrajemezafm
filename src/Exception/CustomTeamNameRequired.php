<?php

declare(strict_types=1);

namespace App\Exception;

final class CustomTeamNameRequired extends DomainError
{
    public static function forRegistration(): self
    {
        return new self('Napiš, za jaký tým chceš hrát.');
    }

    public static function forAdmin(): self
    {
        return new self('Napiš název vlastního týmu.');
    }
}

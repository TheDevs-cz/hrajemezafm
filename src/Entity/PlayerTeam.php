<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * What a player plays for: a catalog team, or a custom team („Jiný tým“) with a name and an optional logo.
 */
final readonly class PlayerTeam
{
    private function __construct(
        public ?Team $catalogTeam,
        public ?string $customName,
        public ?string $customLogo,
    ) {
    }

    public static function catalog(Team $team): self
    {
        return new self($team, null, null);
    }

    public static function custom(string $name, ?string $logo): self
    {
        return new self(null, $name, $logo);
    }
}

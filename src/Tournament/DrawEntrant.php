<?php

declare(strict_types=1);

namespace App\Tournament;

final readonly class DrawEntrant
{
    public function __construct(
        public string $playerId,
        public bool $seeded,
    ) {
    }
}

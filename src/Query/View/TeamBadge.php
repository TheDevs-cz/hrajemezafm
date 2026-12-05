<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * Colours of the logo-less shield badge (brief §1.9): background with a bottom stripe in the accent colour, code in the foreground colour.
 */
final readonly class TeamBadge
{
    public function __construct(
        public string $code,
        public string $background,
        public string $foreground,
        public string $accent,
    ) {
    }
}

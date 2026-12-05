<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * A selectable catalog team (registration form, admin edit form).
 */
final readonly class TeamOption
{
    public function __construct(
        public string $code,
        public string $name,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Command\SetRegistrationOpen;

final readonly class SetRegistrationOpenCommand
{
    public function __construct(
        public bool $open,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Query\View;

final readonly class EditionInfo
{
    public function __construct(
        public string $name,
        public string $slug,
        public \DateTimeImmutable $eventDate,
        public ?string $venue,
        public int $entryFeeCzk,
        public bool $registrationOpen,
    ) {
    }
}

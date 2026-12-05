<?php

declare(strict_types=1);

namespace App\Command\AnonymizeEdition;

final readonly class AnonymizeEditionCommand
{
    public function __construct(
        public string $editionSlug,
    ) {
    }
}

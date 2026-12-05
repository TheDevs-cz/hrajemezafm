<?php

declare(strict_types=1);

namespace App\Event;

/**
 * An uploaded logo is no longer referenced. The file is deleted after the transaction commits,
 * so a rolled-back change never loses a logo that is still in use.
 */
final readonly class LogoReleased
{
    public function __construct(
        public string $path,
    ) {
    }
}

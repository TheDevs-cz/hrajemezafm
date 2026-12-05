<?php

declare(strict_types=1);

namespace App\Service\Text;

final class Text
{
    /**
     * Trims user input; an empty result becomes null.
     */
    public static function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return '' === $value ? null : $value;
    }
}

<?php

declare(strict_types=1);

namespace App\Service\Text;

/**
 * Picks the Czech plural form: 1 hráč, 2–4 hráči, 0 and 5+ hráčů.
 * Callers pass whole phrases, because the verb changes too („zbývá 1 tým“, „zbývají 2 týmy“, „zbývá 5 týmů“).
 */
final class CzechPlural
{
    public static function choose(int $count, string $one, string $few, string $many): string
    {
        $form = match (true) {
            1 === $count => $one,
            $count >= 2 && $count <= 4 => $few,
            default => $many,
        };

        return str_replace('{n}', (string) $count, $form);
    }
}

<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

/**
 * Results that depend on a match. Saving or deleting a result clears them unconditionally (prototype `DOWN`).
 */
final readonly class BracketClearing
{
    /**
     * @return list<BracketKey>
     */
    public static function downstreamOf(BracketKey $key): array
    {
        return match ($key) {
            BracketKey::Q1, BracketKey::Q2 => [BracketKey::S1, BracketKey::F, BracketKey::T],
            BracketKey::Q3, BracketKey::Q4 => [BracketKey::S2, BracketKey::F, BracketKey::T],
            BracketKey::S1, BracketKey::S2 => [BracketKey::F, BracketKey::T],
            BracketKey::F, BracketKey::T => [],
        };
    }
}

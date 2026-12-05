<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;

/**
 * A whole bracket. Names appear only after the groups are closed; until then every side carries a label.
 */
final readonly class BracketBoard
{
    /**
     * @param array<string, BracketMatchCard> $matches keyed q1, q2, q3, q4, s1, s2, f, t (in that order)
     */
    public function __construct(
        public BracketType $type,
        public array $matches,
        public ?PlayerLabel $champion,
        public ?PlayerLabel $thirdPlace,
    ) {
    }

    public function match(BracketKey $key): BracketMatchCard
    {
        return $this->matches[$key->value];
    }

    /**
     * @return list<BracketMatchCard>
     */
    public function round(int $round): array
    {
        return array_values(array_filter($this->matches, static fn (BracketMatchCard $match): bool => $match->key->round() === $round));
    }
}

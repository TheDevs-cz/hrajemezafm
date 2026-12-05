<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

final readonly class BracketView
{
    /**
     * @param array<string, BracketMatchView> $matches keyed by BracketKey value, in order q1..q4, s1, s2, f, t
     */
    public function __construct(
        public BracketType $type,
        public array $matches,
        public ?string $champion,
        public ?string $thirdPlace,
    ) {
    }

    public function match(BracketKey $key): BracketMatchView
    {
        return $this->matches[$key->value];
    }
}

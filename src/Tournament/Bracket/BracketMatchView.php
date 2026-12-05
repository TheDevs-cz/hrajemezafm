<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

final readonly class BracketMatchView
{
    public function __construct(
        public BracketKey $key,
        public string $name,
        public Participant $home,
        public Participant $away,
        public bool $ready,
        public ?BracketResult $result,
        public ?string $winnerId,
        public ?string $loserId,
    ) {
    }
}

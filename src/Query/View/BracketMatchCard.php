<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Tournament\Bracket\BracketKey;

final readonly class BracketMatchCard
{
    public function __construct(
        public BracketKey $key,
        /** „Čtvrtfinále 1“…, „Semifinále 2“, „Finále“ / „Finále poražených“, „O 3. místo“. */
        public string $name,
        public BracketSide $home,
        public BracketSide $away,
        /** Both players are known, so a result can be entered. */
        public bool $ready,
        public bool $played,
    ) {
    }
}

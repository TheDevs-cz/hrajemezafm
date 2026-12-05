<?php

declare(strict_types=1);

namespace App\Query\View;

final readonly class GroupRound
{
    /**
     * @param list<GroupMatchView> $matches three matches
     */
    public function __construct(
        /** 1–5, „{n}. kolo“. */
        public int $number,
        public array $matches,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Query\View;

enum TeamState: string
{
    case Free = 'free';
    case Reserved = 'reserved';
    case Paid = 'paid';

    public function isTaken(): bool
    {
        return self::Free !== $this;
    }
}

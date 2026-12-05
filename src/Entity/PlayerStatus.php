<?php

declare(strict_types=1);

namespace App\Entity;

enum PlayerStatus: string
{
    case Reserved = 'reserved';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Reserved => 'Rezervace',
            self::Paid => 'Zaplaceno',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

enum PartnerType: string
{
    case Title = 'title';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::Title => 'Titulární partner',
            self::Partner => 'Partner',
        };
    }
}

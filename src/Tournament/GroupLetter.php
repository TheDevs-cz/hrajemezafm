<?php

declare(strict_types=1);

namespace App\Tournament;

enum GroupLetter: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    public static function fromIndex(int $index): self
    {
        return self::cases()[$index] ?? throw new \InvalidArgumentException(sprintf('Group index %d is out of range 0..3.', $index));
    }

    public function index(): int
    {
        return match ($this) {
            self::A => 0,
            self::B => 1,
            self::C => 2,
            self::D => 3,
        };
    }

    /** Station number shown on the group page („Stanice FIFA 1“ for group A). */
    public function number(): int
    {
        return $this->index() + 1;
    }
}

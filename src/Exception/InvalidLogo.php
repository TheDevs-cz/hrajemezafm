<?php

declare(strict_types=1);

namespace App\Exception;

final class InvalidLogo extends DomainError
{
    public static function tooLarge(): self
    {
        return new self('Logo může mít nejvýš 2 MB.');
    }

    public static function tooManyPixels(): self
    {
        return new self('Logo je moc velké, může mít nejvýš 4000 × 4000 px.');
    }

    public static function unsupportedType(): self
    {
        return new self('Logo musí být obrázek PNG, JPG, WebP nebo SVG.');
    }

    public static function unreadable(): self
    {
        return new self('Logo se nepodařilo načíst, zkus jiný soubor.');
    }
}

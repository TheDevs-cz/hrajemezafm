<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Symfony\Component\HttpFoundation\Request;

/**
 * Reads the selected competition from the `?hra=` query parameter. Unknown or missing values fall back to FIFA.
 *
 * Returns the plain string so the public templates do not depend on the domain enum. Swap the return type for
 * App\Tournament\Game once it exists (Game::from() accepts the same values).
 */
final class RequestedGame
{
    public const string FIFA = 'fifa';
    public const string NHL = 'nhl';
    public const string QUERY_PARAMETER = 'hra';

    /**
     * @return self::FIFA|self::NHL
     */
    public static function fromRequest(?Request $request): string
    {
        $value = $request?->query->get(self::QUERY_PARAMETER);

        return self::NHL === $value ? self::NHL : self::FIFA;
    }
}

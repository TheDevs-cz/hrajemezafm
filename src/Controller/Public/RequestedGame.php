<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Tournament\Game;
use Symfony\Component\HttpFoundation\Request;

/**
 * Reads the selected competition from the `?hra=` query parameter. Unknown or missing values fall back to FIFA.
 *
 * Templates get the plain string ('fifa'|'nhl'), queries the Game enum.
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

    public static function game(?Request $request): Game
    {
        return Game::from(self::fromRequest($request));
    }
}

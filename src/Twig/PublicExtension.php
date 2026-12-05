<?php

declare(strict_types=1);

namespace App\Twig;

use App\Controller\Public\RequestedGame;
use App\Query\View\TeamSection;
use App\Query\View\TeamTile;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

final readonly class PublicExtension
{
    /** The six logos in the clubs band (brief §2.4). */
    private const array FEATURED_TEAMS = [
        'fifa' => ['PSG', 'RMA', 'MCI', 'FCB', 'BAR', 'ARS'],
        'nhl' => ['BOS', 'PIT', 'COL', 'EDM', 'TOR', 'VGK'],
    ];

    public function __construct(
        private RequestStack $requestStack,
        private Packages $packages,
    ) {
    }

    /**
     * The game of the current request. Templates rendered without a `game` variable (login, errors) use this.
     */
    #[AsTwigFunction('current_game')]
    public function currentGame(): string
    {
        return RequestedGame::fromRequest($this->requestStack->getMainRequest());
    }

    /**
     * Team and partner logos are either AssetMapper paths (catalog, e.g. `images/teams/fifa-PSG.png`)
     * or public URLs of uploaded files (`/uploads/…`, `https://…`).
     */
    #[AsTwigFunction('logo_url')]
    public function logoUrl(string $logo): string
    {
        if (str_starts_with($logo, '/') || str_contains($logo, '://') || str_starts_with($logo, 'data:')) {
            return $logo;
        }

        return $this->packages->getUrl($logo);
    }

    /**
     * The featured catalog teams of the game, in the brief's order (taken or not).
     *
     * @param list<TeamSection> $sections
     *
     * @return list<TeamTile>
     */
    #[AsTwigFunction('featured_teams')]
    public function featuredTeams(array $sections, string $game): array
    {
        $byCode = [];
        foreach ($sections as $section) {
            foreach ($section->teams as $tile) {
                $byCode[$tile->code] = $tile;
            }
        }

        $featured = [];
        foreach (self::FEATURED_TEAMS[$game] ?? [] as $code) {
            if (isset($byCode[$code])) {
                $featured[] = $byCode[$code];
            }
        }

        return $featured;
    }
}

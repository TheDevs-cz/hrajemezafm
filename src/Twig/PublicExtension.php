<?php

declare(strict_types=1);

namespace App\Twig;

use App\Controller\Public\RequestedGame;
use Symfony\Component\Asset\Packages;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

final readonly class PublicExtension
{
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
}

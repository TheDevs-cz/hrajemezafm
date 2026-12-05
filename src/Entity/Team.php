<?php

declare(strict_types=1);

namespace App\Entity;

use App\Tournament\Game;
use App\Tournament\NhlDivision;
use App\Tournament\TeamTier;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Catalog team (24 FIFA clubs, 32 NHL teams), seeded by the initial migration.
 * Never hard-deleted: players reference it (FK RESTRICT). An inactive team is hidden.
 */
#[ORM\Entity]
#[ORM\Table(name: 'team')]
#[ORM\UniqueConstraint(name: 'uniq_team_game_code', columns: ['game', 'code'])]
class Team
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\Column(length: 10, enumType: Game::class)]
        public private(set) Game $game,
        #[ORM\Column(length: 3)]
        public private(set) string $code,
        #[ORM\Column(length: 80)]
        public private(set) string $name,
        /** AssetMapper logical path, e.g. „images/teams/fifa-RMA.png“; null = shield badge. */
        #[ORM\Column(length: 255, nullable: true)]
        public private(set) ?string $logo,
        #[ORM\Column(type: Types::SMALLINT)]
        public private(set) int $position,
        #[ORM\Column(length: 7)]
        public private(set) string $badgeBackground,
        #[ORM\Column(length: 7)]
        public private(set) string $badgeForeground,
        #[ORM\Column(length: 7)]
        public private(set) string $badgeAccent,
        #[ORM\Column(length: 5, nullable: true, enumType: TeamTier::class)]
        public private(set) ?TeamTier $tier = null,
        #[ORM\Column(length: 20, nullable: true, enumType: NhlDivision::class)]
        public private(set) ?NhlDivision $division = null,
        #[ORM\Column]
        public private(set) bool $active = true,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * What a player plays for, ready to render: logo when there is one, otherwise the badge.
 */
final readonly class TeamEmblem
{
    public function __construct(
        public string $name,
        /** Pass to asset(): an AssetMapper path („images/teams/fifa-RMA.png“) or an upload („uploads/teams/….png“). */
        public ?string $logo,
        public TeamBadge $badge,
        /** Catalog code, null for a custom team („Jiný tým“). */
        public ?string $catalogCode,
    ) {
    }
}

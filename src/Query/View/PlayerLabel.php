<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * Public face of a player: nickname, caption and team. Never carries personal data.
 */
final readonly class PlayerLabel
{
    public function __construct(
        public string $id,
        /** Nickname, falls back to „Hráč“. */
        public string $nickname,
        /** Second line under the nickname: the note („A-tým Valcířů“) or the team name. */
        public string $caption,
        public TeamEmblem $team,
    ) {
    }
}

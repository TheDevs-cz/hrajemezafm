<?php

declare(strict_types=1);

namespace App\Command\RegisterPlayer;

use Symfony\Component\Uid\Uuid;

final readonly class RegistrationResult
{
    public function __construct(
        public Uuid $playerId,
        public string $nickname,
        public string $teamName,
        public int $entryFeeCzk,
    ) {
    }

    /**
     * The success box text (brief §2.8).
     */
    public function message(): string
    {
        return sprintf('Díky, %s! Tým %s máš v rezervaci. Oficiálně tě zapíšeme po zaplacení startovného %d Kč.', $this->nickname, $this->teamName, $this->entryFeeCzk);
    }
}

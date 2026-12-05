<?php

declare(strict_types=1);

namespace App\Command\EditPlayer;

use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Admin edit of a player. Team: a catalog code, or a custom team with a name and an optional logo upload.
 */
final readonly class EditPlayerCommand
{
    public function __construct(
        public Uuid $playerId,
        #[Assert\Length(max: 60, maxMessage: 'Přezdívka může mít nejvýš {{ limit }} znaků.')]
        public string $nickname,
        #[Assert\Length(max: 120, maxMessage: 'Popisek může mít nejvýš {{ limit }} znaků.')]
        public ?string $note,
        #[Assert\Length(max: 80, maxMessage: 'Jméno může mít nejvýš {{ limit }} znaků.')]
        public string $firstName,
        #[Assert\Length(max: 80, maxMessage: 'Příjmení může mít nejvýš {{ limit }} znaků.')]
        public string $lastName,
        #[Assert\Length(max: 180, maxMessage: 'E-mail může mít nejvýš {{ limit }} znaků.')]
        public string $email,
        #[Assert\Length(max: 40, maxMessage: 'Telefon může mít nejvýš {{ limit }} znaků.')]
        public ?string $phone,
        public ?int $age,
        public bool $parentalConsent,
        public ?string $teamCode,
        public bool $customTeam,
        #[Assert\Length(max: 80, maxMessage: 'Název týmu může mít nejvýš {{ limit }} znaků.')]
        public ?string $customTeamName,
        /** New logo of the custom team; null keeps the current one. */
        public ?\SplFileInfo $customTeamLogo,
        public bool $removeCustomTeamLogo,
        public bool $seeded,
    ) {
    }
}

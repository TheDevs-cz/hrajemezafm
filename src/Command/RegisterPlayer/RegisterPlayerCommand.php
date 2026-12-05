<?php

declare(strict_types=1);

namespace App\Command\RegisterPlayer;

use App\Tournament\Game;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The public registration form. Strings come untrimmed; the handler checks them in the order of brief §2.8.
 */
final readonly class RegisterPlayerCommand
{
    public function __construct(
        public Game $game,
        #[Assert\Length(max: 80, maxMessage: 'Jméno může mít nejvýš {{ limit }} znaků.')]
        public string $firstName,
        #[Assert\Length(max: 80, maxMessage: 'Příjmení může mít nejvýš {{ limit }} znaků.')]
        public string $lastName,
        #[Assert\Length(max: 180, maxMessage: 'E-mail může mít nejvýš {{ limit }} znaků.')]
        public string $email,
        #[Assert\Length(max: 40, maxMessage: 'Telefon může mít nejvýš {{ limit }} znaků.')]
        public ?string $phone,
        public ?int $age,
        #[Assert\Length(max: 60, maxMessage: 'Přezdívka může mít nejvýš {{ limit }} znaků.')]
        public string $nickname,
        /** Catalog code from the select; ignored when $customTeam is true. */
        public ?string $teamCode,
        /** „Jiný tým“ was chosen. */
        public bool $customTeam,
        #[Assert\Length(max: 80, maxMessage: 'Název týmu může mít nejvýš {{ limit }} znaků.')]
        public ?string $customTeamName,
        public bool $parentalConsent,
        public bool $gdprConsent,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Entity\PlayerStatus;
use App\Tournament\GroupLetter;

/**
 * A player in the admin list and edit form. Contains personal data: admin only.
 */
final readonly class AdminPlayerRow
{
    public function __construct(
        public string $id,
        /** Row number „#n“ in registration order. */
        public int $number,
        /** Payment variable symbol. */
        public int $registrationNumber,
        public string $nickname,
        public ?string $note,
        public TeamEmblem $team,
        /** Catalog code, null for a custom team. */
        public ?string $teamCode,
        public ?string $customTeamName,
        public ?string $customTeamLogo,
        public string $firstName,
        public string $lastName,
        /** „Jméno Příjmení“, or „—“ when empty (anonymised). */
        public string $fullName,
        public ?string $email,
        public ?string $phone,
        public ?int $age,
        public bool $minor,
        public bool $parentalConsent,
        public PlayerStatus $status,
        public bool $seeded,
        public \DateTimeImmutable $createdAt,
        public bool $anonymized,
        /** Group after the draw, null before. */
        public ?GroupLetter $group,
    ) {
    }
}

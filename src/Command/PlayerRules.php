<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Competition;
use App\Entity\Player;
use App\Entity\Team;
use App\Exception\InvalidAge;
use App\Exception\InvalidEmail;
use App\Exception\ParentalConsentRequired;
use App\Exception\TeamNotInCompetition;
use App\Exception\TeamTaken;
use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use Symfony\Component\Mime\Address;

/**
 * Checks shared by the registration and the admin edit of a player.
 */
final readonly class PlayerRules
{
    /** The prototype's e-mail check (brief §2.8). */
    private const string EMAIL_PATTERN = '/^[^@\s]+@[^@\s]+\.[^@\s]+$/u';
    private const int MIN_AGE = 6;
    private const int MAX_AGE = 120;

    public function __construct(
        private TeamRepository $teams,
        private PlayerRepository $players,
    ) {
    }

    /**
     * The prototype's pattern, then the check of Symfony Mime: an address the mailer refuses later (e.g. „a,b@x.cz“)
     * would leave the player registered without the payment e-mail.
     */
    public static function assertValidEmail(string $email): void
    {
        if (1 !== preg_match(self::EMAIL_PATTERN, $email)) {
            throw new InvalidEmail();
        }

        try {
            new Address($email);
        } catch (\InvalidArgumentException) {
            throw new InvalidEmail();
        }
    }

    public static function assertValidAge(?int $age): void
    {
        if (null !== $age && ($age < self::MIN_AGE || $age > self::MAX_AGE)) {
            throw new InvalidAge();
        }
    }

    public static function assertParentalConsent(?int $age, bool $parentalConsent): void
    {
        if (null !== $age && $age < Player::ADULT_AGE && !$parentalConsent) {
            throw new ParentalConsentRequired();
        }
    }

    /**
     * An active catalog team of the competition's game (the form may send a stale code of the other game).
     */
    public function catalogTeam(Competition $competition, string $code): Team
    {
        return $this->teams->findActiveByCode($competition->game, $code) ?? throw new TeamNotInCompetition();
    }

    public function assertTeamFree(Competition $competition, Team $team, ?Player $except = null): void
    {
        if ($this->players->isTeamTaken($competition, $team, $except)) {
            throw new TeamTaken();
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Event\LogoReleased;
use App\Event\PaymentInstructionsRequested;
use App\Event\PlayerPaymentConfirmed;
use App\Event\PlayerRegistered;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * A registration in one competition. The player plays either a catalog team or a custom team (name + optional logo).
 * Name, e-mail, phone and age are personal data: only the admin sees them. AnonymizeEdition wipes them, together
 * with the note and the custom team.
 */
#[ORM\Entity]
#[ORM\Table(name: 'player')]
#[ORM\UniqueConstraint(name: 'uniq_player_competition_team', columns: ['competition_id', 'team_id'], options: ['where' => '(team_id IS NOT NULL)'])]
#[ORM\UniqueConstraint(name: 'uniq_player_edition_email', columns: ['edition_id', 'email_canonical'])]
#[ORM\UniqueConstraint(name: 'uniq_player_edition_registration_number', columns: ['edition_id', 'registration_number'])]
#[ORM\Index(name: 'idx_player_competition_created_at', columns: ['competition_id', 'created_at'])]
class Player implements EntityWithEvents
{
    use HasEvents;

    public const int ADULT_AGE = 18;

    /** Denormalised from the competition for the per-edition unique e-mail and registration number. */
    #[ORM\ManyToOne(targetEntity: Edition::class)]
    #[ORM\JoinColumn(name: 'edition_id', referencedColumnName: 'id', nullable: false)]
    public private(set) Edition $edition;

    #[ORM\Column(length: 10, enumType: PlayerStatus::class)]
    public private(set) PlayerStatus $status = PlayerStatus::Reserved;

    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $paymentConfirmationSentAt = null;

    /** When an e-mail with the bank account (registration confirmation or the follow-up) was queued. */
    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $paymentInstructionsSentAt = null;

    #[ORM\Column(nullable: true)]
    public private(set) ?\DateTimeImmutable $anonymizedAt = null;

    #[ORM\ManyToOne(targetEntity: Team::class)]
    #[ORM\JoinColumn(name: 'team_id', referencedColumnName: 'id', nullable: true)]
    public private(set) ?Team $team = null;

    #[ORM\Column(length: 80, nullable: true)]
    public private(set) ?string $customTeamName = null;

    /** Public path under public/, e.g. „uploads/teams/….png“. */
    #[ORM\Column(length: 255, nullable: true)]
    public private(set) ?string $customTeamLogo = null;

    #[ORM\Column(length: 180, nullable: true)]
    public private(set) ?string $email = null;

    /** Lower-cased e-mail, unique per edition: one person plays one game only. */
    #[ORM\Column(length: 180, nullable: true)]
    public private(set) ?string $emailCanonical = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\ManyToOne(targetEntity: Competition::class)]
        #[ORM\JoinColumn(name: 'competition_id', referencedColumnName: 'id', nullable: false)]
        public private(set) Competition $competition,
        /** Sequential per edition, used as the payment variable symbol. */
        #[ORM\Column]
        public private(set) int $registrationNumber,
        PlayerTeam $team,
        #[ORM\Column(length: 60)]
        public private(set) string $nickname,
        #[ORM\Column(length: 80)]
        public private(set) string $firstName,
        #[ORM\Column(length: 80)]
        public private(set) string $lastName,
        string $email,
        #[ORM\Column(length: 40, nullable: true)]
        public private(set) ?string $phone,
        #[ORM\Column(type: Types::SMALLINT, nullable: true)]
        public private(set) ?int $age,
        #[ORM\Column]
        public private(set) bool $parentalConsent,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $gdprConsentAt,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $createdAt,
        #[ORM\Column(length: 120, nullable: true)]
        public private(set) ?string $note = null,
        #[ORM\Column]
        public private(set) bool $seeded = false,
    ) {
        $this->edition = $competition->edition;
        $this->assignTeam($team);
        $this->changeEmail($email);
    }

    /**
     * A registration from the public form: records PlayerRegistered, which sends the e-mails.
     */
    public static function register(
        Uuid $id,
        Competition $competition,
        int $registrationNumber,
        PlayerTeam $team,
        string $nickname,
        string $firstName,
        string $lastName,
        string $email,
        ?string $phone,
        ?int $age,
        bool $parentalConsent,
        \DateTimeImmutable $now,
    ): self {
        $player = new self(
            id: $id,
            competition: $competition,
            registrationNumber: $registrationNumber,
            team: $team,
            nickname: $nickname,
            firstName: $firstName,
            lastName: $lastName,
            email: $email,
            phone: $phone,
            age: $age,
            parentalConsent: $parentalConsent,
            gdprConsentAt: $now,
            createdAt: $now,
        );
        $player->recordThat(new PlayerRegistered($id));

        return $player;
    }

    public static function canonicalEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function isPaid(): bool
    {
        return PlayerStatus::Paid === $this->status;
    }

    public function isMinor(): bool
    {
        return null !== $this->age && $this->age < self::ADULT_AGE;
    }

    /**
     * Name shown on public pages and in the admin (prototype ES.nick).
     */
    public function displayName(): string
    {
        if ('' !== $this->nickname) {
            return $this->nickname;
        }

        $fullName = trim($this->firstName.' '.$this->lastName);

        return '' !== $fullName ? $fullName : 'Hráč';
    }

    public function teamName(): string
    {
        return $this->team->name ?? $this->customTeamName ?? 'Vlastní tým';
    }

    /**
     * @param bool $notifyPlayer false for demo data: no confirmation e-mail is sent then
     */
    public function markPaid(\DateTimeImmutable $now, bool $notifyPlayer): void
    {
        if ($this->isPaid()) {
            return;
        }

        $this->status = PlayerStatus::Paid;
        $this->paidAt = $now;

        // SendPaymentConfirmationEmail sets paymentConfirmationSentAt once the e-mail is queued, so a failed attempt
        // is repeated the next time the player is marked paid.
        if ($notifyPlayer && null === $this->paymentConfirmationSentAt) {
            $this->recordThat(new PlayerPaymentConfirmed($this->id));
        }
    }

    public function markPaymentConfirmationSent(\DateTimeImmutable $now): void
    {
        $this->paymentConfirmationSentAt = $now;
    }

    /**
     * A reserved player who has not received the bank account yet: who the follow-up payment e-mail goes to.
     */
    public function awaitsPaymentInstructions(): bool
    {
        return !$this->isPaid() && null === $this->anonymizedAt && null !== $this->email && null === $this->paymentInstructionsSentAt;
    }

    /**
     * Records PaymentInstructionsRequested. SendPaymentInstructionsEmail sets paymentInstructionsSentAt once the
     * e-mail is queued, so a failed attempt is repeated by the next send.
     */
    public function requestPaymentInstructions(): bool
    {
        if (!$this->awaitsPaymentInstructions()) {
            return false;
        }

        $this->recordThat(new PaymentInstructionsRequested($this->id));

        return true;
    }

    public function markPaymentInstructionsSent(\DateTimeImmutable $now): void
    {
        $this->paymentInstructionsSentAt ??= $now;
    }

    public function cancelPayment(): void
    {
        $this->status = PlayerStatus::Reserved;
        $this->paidAt = null;
    }

    public function assignTeam(PlayerTeam $team): void
    {
        if (null !== $this->customTeamLogo && $team->customLogo !== $this->customTeamLogo) {
            $this->recordThat(new LogoReleased($this->customTeamLogo));
        }

        $this->team = $team->catalogTeam;
        $this->customTeamName = $team->customName;
        $this->customTeamLogo = $team->customLogo;
    }

    public function changeProfile(
        string $nickname,
        ?string $note,
        string $firstName,
        string $lastName,
        string $email,
        ?string $phone,
        ?int $age,
        bool $parentalConsent,
    ): void {
        $this->changePublicProfile($nickname, $note);
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->changeEmail($email);
        $this->phone = $phone;
        $this->age = $age;
        $this->parentalConsent = $parentalConsent;
    }

    /**
     * The fields shown on public pages. The only profile change allowed after anonymisation.
     */
    public function changePublicProfile(string $nickname, ?string $note): void
    {
        $this->nickname = $nickname;
        $this->note = $note;
    }

    public function setSeeded(bool $seeded): void
    {
        $this->seeded = $seeded;
    }

    /**
     * Called right before the player is removed: the custom logo file is deleted after the transaction commits.
     */
    public function release(): void
    {
        if (null !== $this->customTeamLogo) {
            $this->recordThat(new LogoReleased($this->customTeamLogo));
        }
    }

    /**
     * GDPR: wipes the personal data and the free texts (note, custom team name and logo). Keeps the nickname and the
     * catalog team for the tournament history. The logo file is deleted after commit.
     */
    public function anonymize(\DateTimeImmutable $now): void
    {
        if (null !== $this->anonymizedAt) {
            return;
        }

        $this->release();
        $this->note = null;
        $this->customTeamName = null;
        $this->customTeamLogo = null;
        $this->firstName = '';
        $this->lastName = '';
        $this->email = null;
        $this->emailCanonical = null;
        $this->phone = null;
        $this->age = null;
        $this->anonymizedAt = $now;
    }

    private function changeEmail(string $email): void
    {
        $this->email = trim($email);
        $this->emailCanonical = self::canonicalEmail($email);
    }
}

<?php

declare(strict_types=1);

namespace App\Command\RegisterPlayer;

use App\Command\PlayerRules;
use App\Entity\Competition;
use App\Entity\Player;
use App\Entity\PlayerTeam;
use App\Exception\CompetitionFull;
use App\Exception\CustomTeamNameRequired;
use App\Exception\EmailAlreadyRegistered;
use App\Exception\GdprConsentRequired;
use App\Exception\NameRequired;
use App\Exception\NicknameRequired;
use App\Exception\ParentalConsentRequired;
use App\Exception\TeamRequired;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Identity\ProvideIdentity;
use Psr\Clock\ClockInterface;
use App\Service\Text\Text;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RegisterPlayerHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private PlayerRepository $players,
        private PlayerRules $rules,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RegisterPlayerCommand $command): RegistrationResult
    {
        // The edition lock serialises registrations: capacity, team and e-mail checks below cannot race.
        $edition = $this->editions->lockActiveForWrite();
        $edition->assertRegistrationOpen();

        $firstName = trim($command->firstName);
        $lastName = trim($command->lastName);
        $email = trim($command->email);
        $nickname = trim($command->nickname);
        $customTeamName = trim((string) $command->customTeamName);

        if ('' === $firstName || '' === $lastName) {
            throw new NameRequired();
        }
        PlayerRules::assertValidEmail($email);
        if ('' === $nickname) {
            throw NicknameRequired::forRegistration();
        }
        if (!$command->customTeam && null === Text::nullIfBlank($command->teamCode)) {
            throw TeamRequired::forRegistration();
        }
        if ($command->customTeam && '' === $customTeamName) {
            throw CustomTeamNameRequired::forRegistration();
        }
        PlayerRules::assertValidAge($command->age);
        if (null !== $command->age && $command->age < Player::ADULT_AGE && !$command->parentalConsent) {
            throw new ParentalConsentRequired();
        }
        if (!$command->gdprConsent) {
            throw new GdprConsentRequired();
        }

        $competition = $this->competitions->get($edition, $command->game);
        $catalogTeam = $command->customTeam ? null : $this->rules->catalogTeam($competition, (string) Text::nullIfBlank($command->teamCode));

        if ($this->players->isEmailRegistered($edition, Player::canonicalEmail($email))) {
            throw new EmailAlreadyRegistered();
        }
        if ($this->players->countInCompetition($competition) >= Competition::MAX_PLAYERS) {
            throw new CompetitionFull();
        }
        if (null !== $catalogTeam) {
            $this->rules->assertTeamFree($competition, $catalogTeam);
        }

        $player = Player::register(
            id: $this->identity->next(),
            competition: $competition,
            registrationNumber: $edition->assignRegistrationNumber(),
            team: null !== $catalogTeam ? PlayerTeam::catalog($catalogTeam) : PlayerTeam::custom($customTeamName, null),
            nickname: $nickname,
            firstName: $firstName,
            lastName: $lastName,
            email: $email,
            phone: Text::nullIfBlank($command->phone),
            age: $command->age,
            parentalConsent: $command->parentalConsent,
            now: \DateTimeImmutable::createFromInterface($this->clock->now()),
        );
        $this->players->save($player);

        return new RegistrationResult($player->id, $player->displayName(), $player->teamName(), $edition->entryFeeCzk);
    }
}

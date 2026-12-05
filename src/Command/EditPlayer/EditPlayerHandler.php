<?php

declare(strict_types=1);

namespace App\Command\EditPlayer;

use App\Command\PlayerRules;
use App\Entity\Player;
use App\Entity\PlayerTeam;
use App\Exception\CustomTeamNameRequired;
use App\Exception\EmailAlreadyRegistered;
use App\Exception\NameRequired;
use App\Exception\NicknameRequired;
use App\Exception\SeedingLocked;
use App\Exception\TeamRequired;
use App\Exception\TooManySeeds;
use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Audit\AuditTrail;
use App\Service\Upload\LogoUploader;
use App\Service\Upload\UploadTarget;
use App\Tournament\GroupDraw;
use App\Service\Text\Text;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class EditPlayerHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
        private PlayerRules $rules,
        private LogoUploader $uploader,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(EditPlayerCommand $command): void
    {
        $edition = $this->editions->lockActiveForWrite();
        $player = $this->players->getInEdition($edition, $command->playerId);
        $competition = $player->competition;

        $nickname = trim($command->nickname);
        $customTeamName = trim((string) $command->customTeamName);
        $firstName = trim($command->firstName);
        $lastName = trim($command->lastName);
        $email = trim($command->email);

        // Same order as the prototype's edit panel (brief §6.2), then the personal data.
        if ('' === $nickname) {
            throw NicknameRequired::forAdmin();
        }
        if ($command->customTeam && '' === $customTeamName) {
            throw CustomTeamNameRequired::forAdmin();
        }
        if (!$command->customTeam && null === Text::nullIfBlank($command->teamCode)) {
            throw TeamRequired::forAdmin();
        }
        if ($command->seeded !== $player->seeded && $competition->isDrawn()) {
            throw new SeedingLocked();
        }
        if ($command->seeded && $this->players->countSeeded($competition, $player) >= GroupDraw::MAX_SEEDS) {
            throw new TooManySeeds();
        }
        // An anonymised player has no personal data left: only nickname, note, team and seeding can change.
        $anonymized = null !== $player->anonymizedAt;
        if (!$anonymized) {
            if ('' === $firstName || '' === $lastName) {
                throw new NameRequired();
            }
            PlayerRules::assertValidEmail($email);
            PlayerRules::assertValidAge($command->age);
            PlayerRules::assertParentalConsent($command->age, $command->parentalConsent);
            if ($this->players->isEmailRegistered($edition, Player::canonicalEmail($email), $player)) {
                throw new EmailAlreadyRegistered();
            }
        }

        if ($command->customTeam) {
            $team = PlayerTeam::custom($customTeamName, $this->customLogo($player, $command));
        } else {
            $catalogTeam = $this->rules->catalogTeam($competition, (string) Text::nullIfBlank($command->teamCode));
            $this->rules->assertTeamFree($competition, $catalogTeam, $player);
            $team = PlayerTeam::catalog($catalogTeam);
        }

        if ($anonymized) {
            $player->changePublicProfile($nickname, Text::nullIfBlank($command->note));
        } else {
            $player->changeProfile($nickname, Text::nullIfBlank($command->note), $firstName, $lastName, $email, Text::nullIfBlank($command->phone), $command->age, $command->parentalConsent);
        }
        $player->assignTeam($team);
        $player->setSeeded($command->seeded);

        $this->audit->record('player.edited', 'player', $player->id, [
            'nickname' => $player->nickname,
            'team' => $player->teamName(),
            'seeded' => $player->seeded,
        ]);
    }

    private function customLogo(Player $player, EditPlayerCommand $command): ?string
    {
        if (null !== $command->customTeamLogo) {
            return $this->uploader->store($command->customTeamLogo, UploadTarget::Teams);
        }

        return $command->removeCustomTeamLogo ? null : $player->customTeamLogo;
    }
}

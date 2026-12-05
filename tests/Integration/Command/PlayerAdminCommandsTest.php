<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use App\Command\CancelPlayerPayment\CancelPlayerPaymentCommand;
use App\Command\DeletePlayer\DeletePlayerCommand;
use App\Command\EditPlayer\EditPlayerCommand;
use App\Command\MarkPlayerPaid\MarkPlayerPaidCommand;
use App\Entity\AuditLog;
use App\Entity\PlayerStatus;
use App\Exception\CustomTeamNameRequired;
use App\Exception\EmailAlreadyRegistered;
use App\Exception\InvalidEmail;
use App\Exception\NicknameRequired;
use App\Exception\ParentalConsentRequired;
use App\Exception\PlayerAlreadyDrawn;
use App\Exception\PlayerNotFound;
use App\Exception\SeedingLocked;
use App\Exception\TeamNotInCompetition;
use App\Exception\TeamRequired;
use App\Exception\TeamTaken;
use App\Exception\TooManySeeds;
use App\Query\AdminDashboardQuery;
use App\Repository\PlayerRepository;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Game;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;

final class PlayerAdminCommandsTest extends IntegrationTestCase
{
    public function testPaymentConfirmationIsSentOnlyTheFirstTime(): void
    {
        $this->signInAs('spravce@example.test');
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'hrac@example.test']);

        $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));
        $this->dispatchCommand(new CancelPlayerPaymentCommand($playerId));
        $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));

        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertSame(PlayerStatus::Paid, $player->status);
        self::assertNotNull($player->paymentConfirmationSentAt);

        $paymentMails = $this->paymentMails();
        self::assertCount(1, $paymentMails);
        $mail = $paymentMails[0];
        self::assertEmailAddressContains($mail, 'To', 'hrac@example.test');
        self::assertEmailTextBodyContains($mail, 'startovné 350 Kč nám dorazilo');

        $audit = $this->entityManager()->getRepository(AuditLog::class)->findBy(['subjectId' => $playerId], ['createdAt' => 'ASC', 'id' => 'ASC']);
        self::assertSame(['player.marked_paid', 'player.payment_cancelled', 'player.marked_paid'], array_map(static fn (AuditLog $log): string => $log->action, $audit));
        self::assertSame('spravce@example.test', $audit[0]->actor);
        self::assertSame(['nickname' => $player->nickname], $audit[0]->payload);
    }

    public function testPaymentConfirmationIsRetriedWhenItCouldNotBeQueued(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'hrac@example.test']);
        // An address saved before the stricter e-mail check: the mailer refuses it.
        $this->entityManager()->getConnection()->executeStatement("UPDATE player SET email = 'hrac,druhy@example.test' WHERE id = ?", [$playerId->toRfc4122()]);
        $this->entityManager()->clear();

        $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));

        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertSame(PlayerStatus::Paid, $player->status);
        self::assertNull($player->paymentConfirmationSentAt, 'Nothing was queued, so nothing counts as sent.');
        self::assertSame([], $this->paymentMails());

        $this->dispatchCommand($this->edit($playerId, ['email' => 'hrac@example.test']));
        $this->dispatchCommand(new CancelPlayerPaymentCommand($playerId));
        $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));

        self::assertNotNull($this->serviceOf(PlayerRepository::class)->get($playerId)->paymentConfirmationSentAt);
        self::assertCount(1, $this->paymentMails());
    }

    public function testCancelledPaymentFreesTheTeamStateBackToReserved(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');
        $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));
        $this->dispatchCommand(new CancelPlayerPaymentCommand($playerId));

        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertSame(PlayerStatus::Reserved, $player->status);
        self::assertNull($player->paidAt);
    }

    public function testEditChangesProfileAndTeam(): void
    {
        $playerId = $this->tournament()->register(Game::Nhl, 'BOS');

        $this->dispatchCommand($this->edit($playerId, ['nickname' => ' Rys_FM ', 'note' => 'A-tým Rysů', 'teamCode' => 'PIT', 'email' => 'novy@example.test', 'age' => 16, 'parentalConsent' => true]));

        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertSame('Rys_FM', $player->nickname);
        self::assertSame('A-tým Rysů', $player->note);
        self::assertSame('PIT', $player->team?->code);
        self::assertSame('novy@example.test', $player->emailCanonical);
        self::assertTrue($player->isMinor());

        // BOS is free again.
        $this->tournament()->register(Game::Nhl, 'BOS');
    }

    public function testEditToCustomTeam(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');

        $this->dispatchCommand($this->edit($playerId, ['customTeam' => true, 'customTeamName' => 'SK Slavia Praha', 'teamCode' => null]));

        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertNull($player->team);
        self::assertSame('SK Slavia Praha', $player->teamName());
    }

    public function testEditValidation(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');
        $this->tournament()->register(Game::Fifa, 'RMA', ['email' => 'obsazeny@example.test']);

        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['nickname' => ' '])), NicknameRequired::class, 'Přezdívka nesmí být prázdná.');
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['customTeam' => true, 'customTeamName' => ''])), CustomTeamNameRequired::class, 'Napiš název vlastního týmu.');
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['teamCode' => ''])), TeamRequired::class, 'Vyber tým.');
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['teamCode' => 'RMA'])), TeamTaken::class);
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['teamCode' => 'BOS'])), TeamNotInCompetition::class);
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['email' => 'OBSAZENY@example.test', 'nickname' => 'Zmeneno'])), EmailAlreadyRegistered::class);
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['email' => 'jan,novak@example.test'])), InvalidEmail::class, 'Zkontroluj e-mail.');
        $this->assertFails(fn () => $this->dispatchCommand($this->edit($playerId, ['age' => 16, 'parentalConsent' => false])), ParentalConsentRequired::class, 'Hráči do 18 let potřebují souhlas rodiče, zaškrtni ho prosím.');

        // A refused edit leaves nothing half-applied for the rest of the request.
        $row = $this->serviceOf(AdminDashboardQuery::class)->player(Game::Fifa, $playerId);
        self::assertSame('PSG', $row->teamCode);
        self::assertNotSame('Zmeneno', $row->nickname);
    }

    public function testAnonymisedPlayerKeepsOnlyNicknameNoteAndTeamEditable(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG', ['nickname' => 'Lipina_07']);
        $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027'));

        // The edit panel sends no personal data for an anonymised player; anything posted anyway is ignored.
        $this->dispatchCommand($this->edit($playerId, ['nickname' => 'Lipina', 'note' => 'Vítěz 2027', 'teamCode' => 'RMA', 'firstName' => 'Jan', 'email' => 'jan@example.test', 'age' => 16]));

        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertSame('Lipina', $player->nickname);
        self::assertSame('Vítěz 2027', $player->note);
        self::assertSame('RMA', $player->team?->code);
        self::assertSame('', $player->firstName);
        self::assertNull($player->email);
        self::assertNull($player->emailCanonical);
        self::assertNull($player->age);
    }

    public function testAtMostFourSeedsPerCompetition(): void
    {
        $players = $this->tournament()->fill(Game::Fifa, 5);
        foreach (array_slice($players, 0, 4) as $playerId) {
            $this->tournament()->seed(Game::Fifa, $playerId);
        }

        $this->assertFails(
            fn () => $this->tournament()->seed(Game::Fifa, $players[4]),
            TooManySeeds::class,
            'Nasazení můžou být maximálně 4 hráči (jeden do každé skupiny).',
        );
        // A seed can be saved again without counting itself.
        $this->tournament()->seed(Game::Fifa, $players[0]);
        // Seeds of the other game are counted separately.
        $this->tournament()->seed(Game::Nhl, $this->tournament()->register(Game::Nhl));
    }

    public function testSeedingIsLockedAfterTheDrawButTheTeamCanChange(): void
    {
        $players = $this->tournament()->fill(Game::Fifa);
        $this->tournament()->draw(Game::Fifa);

        $this->assertFails(fn () => $this->tournament()->seed(Game::Fifa, $players[0]), SeedingLocked::class);
        $this->dispatchCommand($this->edit($players[0], ['customTeam' => true, 'customTeamName' => 'Baník Ostrava', 'teamCode' => null]));

        self::assertSame('Baník Ostrava', $this->serviceOf(PlayerRepository::class)->get($players[0])->teamName());
    }

    public function testDeleteFreesTheTeam(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');

        $this->dispatchCommand(new DeletePlayerCommand($playerId));

        $this->assertFails(fn () => $this->serviceOf(PlayerRepository::class)->get($playerId), PlayerNotFound::class);
        $this->tournament()->register(Game::Fifa, 'PSG');
    }

    public function testDrawnPlayerCannotBeDeleted(): void
    {
        $players = $this->tournament()->fill(Game::Nhl);
        $this->tournament()->draw(Game::Nhl);

        $this->assertFails(
            fn () => $this->dispatchCommand(new DeletePlayerCommand($players[3])),
            PlayerAlreadyDrawn::class,
            'Hráč už je rozlosovaný. Nejdřív zruš losování, nebo mu jen změň tým.',
        );
    }

    public function testAuditLogNeverContainsPersonalData(): void
    {
        $this->signInAs('spravce@example.test');
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG', ['firstName' => 'Bedřich', 'lastName' => 'Smetánka', 'email' => 'bedrich.smetanka@example.test', 'phone' => '603 111 222']);

        $this->dispatchCommand(new MarkPlayerPaidCommand($playerId));
        $this->dispatchCommand($this->edit($playerId, ['firstName' => 'Antonín', 'lastName' => 'Dvořáček', 'email' => 'antonin.dvoracek@example.test', 'phone' => '777 999 888', 'age' => 41, 'note' => 'Kapitán']));
        $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027'));

        $logs = $this->entityManager()->getRepository(AuditLog::class)->findAll();
        self::assertSame(['player.marked_paid', 'player.edited', 'edition.anonymized'], array_map(static fn (AuditLog $log): string => $log->action, $logs));
        $payloads = (string) json_encode(array_map(static fn (AuditLog $log): array => $log->payload, $logs), \JSON_UNESCAPED_UNICODE);
        foreach (['Bedřich', 'Smetánka', 'bedrich.smetanka', 'Antonín', 'Dvořáček', 'antonin.dvoracek', '603 111 222', '777 999 888', '41'] as $personal) {
            self::assertStringNotContainsString($personal, $payloads);
        }
    }

    public function testUnknownPlayerIsReported(): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(new MarkPlayerPaidCommand(Uuid::v7())), PlayerNotFound::class);
    }

    /**
     * @return list<Email>
     */
    private function paymentMails(): array
    {
        return array_values(array_filter(self::getMailerMessages(), static fn ($message): bool => $message instanceof Email && str_starts_with((string) $message->getSubject(), 'Startovné máme')));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function edit(Uuid $playerId, array $overrides): EditPlayerCommand
    {
        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);

        return new EditPlayerCommand(...[
            'playerId' => $playerId,
            'nickname' => $player->nickname,
            'note' => $player->note,
            'firstName' => $player->firstName,
            'lastName' => $player->lastName,
            'email' => (string) $player->email,
            'phone' => $player->phone,
            'age' => $player->age,
            'parentalConsent' => $player->parentalConsent,
            'teamCode' => $player->team?->code,
            'customTeam' => null === $player->team,
            'customTeamName' => $player->customTeamName,
            'customTeamLogo' => null,
            'removeCustomTeamLogo' => false,
            'seeded' => $player->seeded,
            ...$overrides,
        ]);
    }
}

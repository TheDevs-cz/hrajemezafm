<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\AddPartner\AddPartnerCommand;
use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use App\Command\DeletePartner\DeletePartnerCommand;
use App\Entity\PartnerType;
use App\Exception\EditionNotFound;
use App\Exception\InvalidPartnerUrl;
use App\Exception\PartnerNameRequired;
use App\Exception\PartnerNotFound;
use App\Query\PublicTournamentQuery;
use App\Repository\PlayerRepository;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Game;
use Symfony\Component\Uid\Uuid;

final class EditionCommandsTest extends IntegrationTestCase
{
    public function testPartnersAreAddedInOrderWithNormalisedUrls(): void
    {
        $this->dispatchCommand(new AddPartnerCommand(' Pivovar Radegast ', 'radegast.cz', PartnerType::Partner, null));
        $this->dispatchCommand(new AddPartnerCommand('Hlavní partner', 'http://example.test/a?b=1', PartnerType::Title, null));
        $this->dispatchCommand(new AddPartnerCommand('Bez webu', '  ', PartnerType::Partner, null));

        $partners = $this->serviceOf(PublicTournamentQuery::class)->partners();
        self::assertSame('Hlavní partner', $partners->title?->name);
        self::assertSame('http://example.test/a?b=1', $partners->title->url);
        self::assertSame(['Pivovar Radegast', 'Bez webu'], array_map(static fn ($partner): string => $partner->name, $partners->partners));
        self::assertSame(['https://radegast.cz', null], array_map(static fn ($partner): ?string => $partner->url, $partners->partners));
    }

    public function testPartnerValidation(): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(new AddPartnerCommand(' ', null, PartnerType::Partner, null)), PartnerNameRequired::class, 'Vyplň název partnera.');
        $this->assertFails(fn () => $this->dispatchCommand(new AddPartnerCommand('X', 'javascript:alert(1)', PartnerType::Partner, null)), InvalidPartnerUrl::class);
        $this->assertFails(fn () => $this->dispatchCommand(new AddPartnerCommand('X', 'not a url', PartnerType::Partner, null)), InvalidPartnerUrl::class);
    }

    public function testDeletePartner(): void
    {
        $id = $this->dispatchCommand(new AddPartnerCommand('Pivovar', null, PartnerType::Partner, null));
        self::assertInstanceOf(Uuid::class, $id);

        $this->dispatchCommand(new DeletePartnerCommand($id));

        self::assertSame([], $this->serviceOf(PublicTournamentQuery::class)->partners()->partners);
        $this->assertFails(fn () => $this->dispatchCommand(new DeletePartnerCommand($id)), PartnerNotFound::class);
    }

    public function testAnonymisationWipesPersonalDataAndKeepsTheHistory(): void
    {
        $first = $this->tournament()->register(Game::Fifa, 'PSG', ['nickname' => 'Lipina_07']);
        $second = $this->tournament()->register(Game::Nhl, 'BOS');

        self::assertSame(2, $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027')));
        self::assertSame(0, $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027')));

        $player = $this->serviceOf(PlayerRepository::class)->get($first);
        self::assertSame('Lipina_07', $player->nickname);
        self::assertSame('PSG', $player->team?->code);
        self::assertSame('', $player->firstName);
        self::assertSame('', $player->lastName);
        self::assertNull($player->email);
        self::assertNull($player->phone);
        self::assertNull($player->age);
        self::assertNotNull($player->anonymizedAt);
        self::assertNull($this->serviceOf(PlayerRepository::class)->get($second)->emailCanonical);
    }

    public function testAnonymisationWipesNotesAndCustomTeams(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, null, ['customTeam' => true, 'customTeamName' => 'Jan Novák FC', 'nickname' => 'Lipina_07']);
        $this->entityManager()->getConnection()->executeStatement("UPDATE player SET note = 'Brácha Jana Nováka' WHERE id = ?", [$playerId->toRfc4122()]);
        $this->entityManager()->clear();

        $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027'));

        $this->entityManager()->clear();
        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);
        self::assertSame('Lipina_07', $player->nickname);
        self::assertNull($player->note);
        self::assertNull($player->customTeamName);
        self::assertNull($player->customTeamLogo);
        self::assertSame('Vlastní tým', $player->teamName());
    }

    public function testAnonymisationDeletesQueuedAndFailedMailsOfThePlayers(): void
    {
        $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'Jan.Novak@example.test']);
        $this->tournament()->register(Game::Nhl, 'BOS', ['email' => 'eva_mala@example.test']);
        $connection = $this->entityManager()->getConnection();
        $insert = static fn (string $queue, string $body): int => (int) $connection->executeStatement(
            "INSERT INTO messenger_messages (body, headers, queue_name, created_at, available_at) VALUES (?, '[]', ?, NOW(), NOW())",
            [$body, $queue],
        );
        // Bodies as Messenger's PhpSerializer writes them: addslashes(serialize()), base64 when not valid UTF-8.
        $insert('default', addslashes(serialize(['to' => 'jan.novak@example.test', 'subject' => 'Tým "PSG"'])));
        $insert('failed', base64_encode(addslashes(serialize(['to' => 'EVA_MALA@example.test', 'raw' => "\xff"]))));
        $insert('default', addslashes(serialize(['to' => 'evaxmala@example.test'])));
        $insert('default', addslashes(serialize(['to' => 'admin@example.test'])));

        $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027'));

        $left = $connection->fetchFirstColumn('SELECT body FROM messenger_messages ORDER BY id');
        self::assertCount(2, $left, '„_“ is not a wildcard and other addresses stay.');
        self::assertStringContainsString('evaxmala@example.test', (string) $left[0]);
        self::assertStringContainsString('admin@example.test', (string) $left[1]);
    }

    public function testAnonymisingAnUnknownEditionFails(): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(new AnonymizeEditionCommand('neexistuje')), EditionNotFound::class);
    }
}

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

    public function testAnonymisingAnUnknownEditionFails(): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(new AnonymizeEditionCommand('neexistuje')), EditionNotFound::class);
    }
}

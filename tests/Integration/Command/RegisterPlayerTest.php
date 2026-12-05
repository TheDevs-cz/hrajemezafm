<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\DeletePlayer\DeletePlayerCommand;
use App\Command\RegisterPlayer\RegistrationResult;
use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Entity\Player;
use App\Entity\PlayerStatus;
use App\Exception\CompetitionFull;
use App\Exception\DomainError;
use App\Exception\EmailAlreadyRegistered;
use App\Exception\ParentalConsentRequired;
use App\Exception\RegistrationClosed;
use App\Exception\TeamNotInCompetition;
use App\Exception\TeamTaken;
use App\Repository\PlayerRepository;
use App\Tests\Support\IntegrationTestCase;
use App\Tests\Support\TournamentBuilder;
use App\Tournament\Game;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mime\Email;

final class RegisterPlayerTest extends IntegrationTestCase
{
    public function testRegistrationReservesTheTeamAndSendsBothEmails(): void
    {
        /** @var RegistrationResult $result */
        $result = $this->dispatchCommand(TournamentBuilder::registration(Game::Fifa, [
            'teamCode' => 'RMA',
            'nickname' => '  Lipina_07 ',
            'email' => ' Tomas@Example.TEST ',
            'phone' => '  ',
        ]));

        self::assertSame('Díky, Lipina_07! Tým Real Madrid máš v rezervaci. Oficiálně tě zapíšeme po zaplacení startovného 350 Kč.', $result->message());

        $player = $this->serviceOf(PlayerRepository::class)->get($result->playerId);
        self::assertSame(PlayerStatus::Reserved, $player->status);
        self::assertSame('Lipina_07', $player->nickname);
        self::assertSame('Tomas@Example.TEST', $player->email);
        self::assertSame('tomas@example.test', $player->emailCanonical);
        self::assertNull($player->phone);
        self::assertSame('RMA', $player->team?->code);
        self::assertSame(1, $player->registrationNumber);

        self::assertQueuedEmailCount(2);
        $confirmation = $this->mailTo('Tomas@Example.TEST');
        self::assertSame('robot@example.test', $confirmation->getFrom()[0]->getAddress());
        self::assertSame('Stovky × Polárka eCup', $confirmation->getFrom()[0]->getName());
        self::assertEmailHeaderSame($confirmation, 'Reply-To', 'admin@example.test');
        self::assertEmailTextBodyContains($confirmation, 'Variabilní symbol: 1');
        self::assertEmailTextBodyContains($confirmation, 'Částka: 350 Kč');
        self::assertEmailTextBodyContains($confirmation, 'Platební údaje ti pošleme v dalším e-mailu.');
        self::assertEmailHtmlBodyContains($confirmation, 'Real Madrid');

        $notification = $this->mailTo('admin@example.test');
        self::assertEmailAddressContains($notification, 'Reply-To', 'Tomas@Example.TEST');
        self::assertEmailTextBodyContains($notification, 'Obsazenost: 1/24');
    }

    public function testCustomTeamsNeverBlockEachOtherOrTheCatalog(): void
    {
        $custom = ['customTeam' => true, 'customTeamName' => 'SK Slavia Praha'];
        $first = $this->dispatchCommand(TournamentBuilder::registration(Game::Fifa, $custom));
        $second = $this->dispatchCommand(TournamentBuilder::registration(Game::Fifa, $custom));

        self::assertInstanceOf(RegistrationResult::class, $first);
        self::assertInstanceOf(RegistrationResult::class, $second);
        self::assertSame('SK Slavia Praha', $second->teamName);
        self::assertCount(24, $this->tournamentFreeTeams());
    }

    /**
     * @param array<string, mixed> $input
     */
    #[DataProvider('invalidInputs')]
    public function testInputIsCheckedInTheBriefsOrder(array $input, string $message): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(TournamentBuilder::registration(Game::Fifa, ['teamCode' => 'PSG', ...$input])), DomainError::class, $message);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'name before everything' => [['firstName' => ' ', 'email' => 'nope', 'nickname' => ''], 'Vyplň jméno a příjmení.'];
        yield 'last name' => [['lastName' => ''], 'Vyplň jméno a příjmení.'];
        yield 'e-mail before nickname' => [['email' => 'tomas@example', 'nickname' => ''], 'Zkontroluj e-mail.'];
        yield 'nickname' => [['nickname' => '  '], 'Vyplň přezdívku (PSN).'];
        yield 'team' => [['teamCode' => ''], 'Vyber tým, za který chceš hrát.'];
        yield 'custom team name' => [['customTeam' => true, 'customTeamName' => ' '], 'Napiš, za jaký tým chceš hrát.'];
        yield 'minor without consent' => [['age' => 16], 'Hráči do 18 let potřebují souhlas rodiče, zaškrtni ho prosím.'];
        yield 'age out of range' => [['age' => 3], 'Zkontroluj věk.'];
        yield 'gdpr' => [['gdprConsent' => false], 'Potvrď souhlas se zpracováním osobních údajů.'];
        yield 'team of the other game' => [['teamCode' => 'BOS'], 'Tenhle tým v soutěži není, vyber prosím jiný.'];
    }

    public function testMinorWithParentalConsentCanRegister(): void
    {
        $result = $this->dispatchCommand(TournamentBuilder::registration(Game::Nhl, ['teamCode' => 'BOS', 'age' => 16, 'parentalConsent' => true]));

        self::assertInstanceOf(RegistrationResult::class, $result);
        $this->assertFails(
            fn () => $this->dispatchCommand(TournamentBuilder::registration(Game::Nhl, ['teamCode' => 'PIT', 'age' => 17])),
            ParentalConsentRequired::class,
        );
    }

    public function testEmailIsUniqueAcrossBothGamesCaseInsensitive(): void
    {
        $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'petr@example.test']);

        $this->assertFails(
            fn () => $this->tournament()->register(Game::Nhl, 'BOS', ['email' => ' PETR@Example.test']),
            EmailAlreadyRegistered::class,
            'Tento e-mail už je přihlášený. Hrát se dá jen jedna hra.',
        );
    }

    public function testTakenTeamIsRejected(): void
    {
        $this->tournament()->register(Game::Fifa, 'BAR');

        $this->assertFails(
            fn () => $this->tournament()->register(Game::Fifa, 'BAR'),
            TeamTaken::class,
            'Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.',
        );
    }

    public function testCompetitionTakesAtMost24Players(): void
    {
        $this->tournament()->fill(Game::Nhl);

        $this->assertFails(
            fn () => $this->tournament()->register(Game::Nhl, 'SEA'),
            CompetitionFull::class,
            'Tahle soutěž je už plná.',
        );
        // The other game is independent.
        $this->tournament()->register(Game::Fifa, 'PSG');
    }

    public function testCapacityIsCheckedBeforeTheTeam(): void
    {
        $this->tournament()->fill(Game::Fifa);

        $this->assertFails(fn () => $this->tournament()->register(Game::Fifa, 'PSG'), CompetitionFull::class);
    }

    public function testClosedRegistrationIsRefused(): void
    {
        $this->dispatchCommand(new SetRegistrationOpenCommand(false));

        $this->assertFails(fn () => $this->tournament()->register(Game::Fifa, 'PSG'), RegistrationClosed::class, 'Registrace je teď uzavřená.');

        $this->dispatchCommand(new SetRegistrationOpenCommand(true));
        $this->tournament()->register(Game::Fifa, 'PSG');
    }

    public function testRegistrationNumbersAreNeverReused(): void
    {
        $first = $this->tournament()->register(Game::Fifa, 'PSG');
        $this->dispatchCommand(new DeletePlayerCommand($first));
        $second = $this->tournament()->register(Game::Nhl, 'BOS');

        self::assertSame(2, $this->serviceOf(PlayerRepository::class)->get($second)->registrationNumber);
        self::assertSame(2, $this->activeEdition()->registrationCounter);
    }

    public function testInvalidRegistrationChangesNothing(): void
    {
        $this->assertFails(fn () => $this->tournament()->register(Game::Fifa, 'PSG', ['gdprConsent' => false]), DomainError::class);

        self::assertSame(0, $this->activeEdition()->registrationCounter);
        self::assertSame(0, $this->entityManager()->getRepository(Player::class)->count([]));
        self::assertQueuedEmailCount(0);
    }

    public function testUnknownCatalogCodeIsRejected(): void
    {
        $this->assertFails(fn () => $this->tournament()->register(Game::Fifa, 'XXX'), TeamNotInCompetition::class);
    }

    private function mailTo(string $address): Email
    {
        foreach (self::getMailerMessages() as $message) {
            if ($message instanceof Email && $address === $message->getTo()[0]->getAddress()) {
                return $message;
            }
        }

        self::fail('No e-mail to '.$address);
    }

    /**
     * @return list<\App\Query\View\TeamOption>
     */
    private function tournamentFreeTeams(): array
    {
        return $this->serviceOf(\App\Query\PublicTournamentQuery::class)->freeTeams(Game::Fifa);
    }
}

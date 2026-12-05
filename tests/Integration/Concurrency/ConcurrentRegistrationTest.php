<?php

declare(strict_types=1);

namespace App\Tests\Integration\Concurrency;

use App\Exception\TeamTaken;
use App\Tests\Support\IntegrationTestCase;
use App\Tests\Support\TournamentBuilder;
use App\Tournament\Game;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\Uid\Uuid;

/**
 * Two people register the same team at the same moment. A second, independent connection plays the rival
 * request; its changes are committed for real, so this class runs outside the dama rollback and cleans up.
 */
#[SkipDatabaseRollback]
final class ConcurrentRegistrationTest extends IntegrationTestCase
{
    private const string LOCK_NOT_AVAILABLE = '55P03';

    private Connection $rival;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rival = DriverManager::getConnection($this->entityManager()->getConnection()->getParams());
    }

    protected function tearDown(): void
    {
        if ($this->rival->isTransactionActive()) {
            $this->rival->rollBack();
        }
        $this->rival->executeStatement('DELETE FROM player');
        $this->rival->executeStatement('UPDATE edition SET registration_counter = 0');
        $this->rival->close();
        $this->entityManager()->getConnection()->executeStatement('RESET lock_timeout');

        parent::tearDown();
    }

    public function testSecondRegistrationOfTheSameTeamCannotSucceed(): void
    {
        // The rival request holds the edition lock, as every write handler does first.
        $this->rival->beginTransaction();
        $editionId = $this->rival->fetchOne('SELECT id FROM edition WHERE is_active FOR UPDATE');
        self::assertIsString($editionId);

        // Our request waits for the lock instead of reading a stale "team is free".
        $this->entityManager()->getConnection()->executeStatement("SET lock_timeout = '300ms'");
        try {
            $this->tournament()->register(Game::Fifa, 'RMA');
            self::fail('The registration must wait for the edition lock.');
        } catch (DriverException $exception) {
            self::assertSame(self::LOCK_NOT_AVAILABLE, $exception->getSQLState());
        }

        // The rival takes Real Madrid and commits; only then do we get the lock.
        $this->insertRivalPlayer($editionId, 'RMA', 1);
        $this->rival->executeStatement('UPDATE edition SET registration_counter = 1 WHERE id = ?', [$editionId]);
        $this->rival->commit();

        self::ensureKernelShutdown();
        self::bootKernel();
        $this->entityManager()->getConnection()->executeStatement('RESET lock_timeout');

        $this->assertFails(
            fn () => $this->tournament()->register(Game::Fifa, 'RMA', ['email' => 'druhy@example.test']),
            TeamTaken::class,
            'Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.',
        );
        self::assertSame(1, (int) $this->rival->fetchOne("SELECT count(*) FROM player p JOIN team t ON t.id = p.team_id WHERE t.code = 'RMA' AND t.game = 'fifa'"));

        // The next registration continues the counter of the rival.
        $this->dispatchCommand(TournamentBuilder::registration(Game::Fifa, ['teamCode' => 'PSG']));
        self::assertSame(2, $this->activeEdition()->registrationCounter);
    }

    public function testDatabaseRejectsTheSameTeamTwiceEvenWithoutTheLock(): void
    {
        $editionId = (string) $this->rival->fetchOne('SELECT id FROM edition WHERE is_active');
        $this->insertRivalPlayer($editionId, 'BAR', 1);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->insertRivalPlayer($editionId, 'BAR', 2);
    }

    private function insertRivalPlayer(string $editionId, string $teamCode, int $registrationNumber): void
    {
        $competitionId = $this->rival->fetchOne("SELECT id FROM competition WHERE edition_id = ? AND game = 'fifa'", [$editionId]);
        $teamId = $this->rival->fetchOne("SELECT id FROM team WHERE game = 'fifa' AND code = ?", [$teamCode]);

        $this->rival->insert('player', [
            'id' => Uuid::v7()->toRfc4122(),
            'competition_id' => $competitionId,
            'edition_id' => $editionId,
            'registration_number' => $registrationNumber,
            'team_id' => $teamId,
            'nickname' => 'Rival'.$registrationNumber,
            'first_name' => 'Rival',
            'last_name' => 'Hráč',
            'email' => sprintf('rival%d@example.test', $registrationNumber),
            'email_canonical' => sprintf('rival%d@example.test', $registrationNumber),
            'status' => 'reserved',
            'seeded' => 'false',
            'parental_consent' => 'false',
            'gdpr_consent_at' => '2027-01-01 10:00:00',
            'created_at' => '2027-01-01 10:00:00',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure;

use App\Tests\Support\IntegrationTestCase;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;
use Symfony\Component\Messenger\Bridge\Doctrine\Transport\DoctrineTransportFactory;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;

/**
 * The tests run with in-memory transports and mock sessions; these check the real tables of the migration.
 */
final class DatabaseInfrastructureTest extends IntegrationTestCase
{
    public function testMessengerDoctrineTransportWorksWithoutAutoSetup(): void
    {
        $transport = new DoctrineTransportFactory($this->serviceOf(ManagerRegistry::class))
            ->createTransport('doctrine://default?auto_setup=0&queue_name=infrastructure_test', [], new PhpSerializer());

        $transport->send(new Envelope(new \stdClass()));
        $received = [...$transport->get()];

        self::assertCount(1, $received);
        self::assertInstanceOf(\stdClass::class, $received[0]->getMessage());
        $transport->ack($received[0]);
        self::assertSame([], [...$transport->get()]);
    }

    public function testSessionsAreStoredInPostgres(): void
    {
        // Same handler and lock mode as config/services.yaml, pointed at the test database
        // (the DSN there is DATABASE_URL, without Doctrine's _test suffix). It commits for real; the test cleans up.
        $params = $this->entityManager()->getConnection()->getParams();
        $handler = new PdoSessionHandler(
            sprintf('postgresql://%s:%s@%s:%d/%s', $params['user'] ?? '', $params['password'] ?? '', $params['host'] ?? '', $params['port'] ?? 5432, $params['dbname'] ?? ''),
            ['lock_mode' => PdoSessionHandler::LOCK_ADVISORY],
        );
        $sessionId = bin2hex(random_bytes(16));

        self::assertTrue($handler->open('', 'PHPSESSID'));
        self::assertSame('', $handler->read($sessionId));
        self::assertTrue($handler->write($sessionId, 'admin|s:5:"login";'));
        self::assertTrue($handler->close());

        self::assertTrue($handler->open('', 'PHPSESSID'));
        self::assertSame('admin|s:5:"login";', $handler->read($sessionId));
        self::assertTrue($handler->destroy($sessionId));
        self::assertTrue($handler->close());

        self::assertTrue($handler->open('', 'PHPSESSID'));
        self::assertSame('', $handler->read($sessionId));
        self::assertTrue($handler->close());
    }
}

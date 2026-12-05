<?php

declare(strict_types=1);

namespace App\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * The Messenger table `messenger_messages` (Doctrine transport): queued e-mails (`default` queue) and failed ones
 * (`failed` queue). The bodies are serialized PHP, so they are searched in PHP, not with SQL LIKE.
 */
final readonly class QueuedMessageRepository
{
    private const string TABLE = 'messenger_messages';

    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * Deletes every message (any queue) whose body contains one of the e-mail addresses, case-insensitive.
     *
     * @param list<string> $emails
     *
     * @return int number of deleted messages
     */
    public function deleteMentioning(array $emails): int
    {
        $needles = array_values(array_unique(array_filter(array_map(static fn (string $email): string => strtolower(trim($email)), $emails))));
        if ([] === $needles) {
            return 0;
        }

        $ids = [];
        foreach ($this->connection->iterateAssociative('SELECT id, body FROM '.self::TABLE) as $row) {
            $body = strtolower(self::decodedBody((string) $row['body']));
            foreach ($needles as $needle) {
                if (str_contains($body, $needle)) {
                    $ids[] = (int) $row['id'];
                    break;
                }
            }
        }

        if ([] === $ids) {
            return 0;
        }

        return (int) $this->connection->executeStatement('DELETE FROM '.self::TABLE.' WHERE id IN (?)', [$ids], [ArrayParameterType::INTEGER]);
    }

    /**
     * Undoes the encoding of Messenger's PhpSerializer: base64 for non-UTF-8 payloads, then addslashes.
     */
    private static function decodedBody(string $body): string
    {
        if (!str_ends_with($body, '}')) {
            $body = base64_decode($body, true);
            if (false === $body) {
                return '';
            }
        }

        return stripslashes($body);
    }
}

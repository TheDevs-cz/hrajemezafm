<?php

declare(strict_types=1);

namespace App\Service\Audit;

use App\Entity\AuditLog;
use App\Service\Identity\ProvideIdentity;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Uid\Uuid;

/**
 * Writes the audit log of admin commands in the command's own transaction.
 */
final readonly class AuditTrail
{
    public const string CONSOLE_ACTOR = 'console';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
        private Security $security,
    ) {
    }

    /**
     * The signed-in admin's e-mail, or „console“ for CLI commands.
     */
    public function actor(): string
    {
        return $this->security->getUser()?->getUserIdentifier() ?? self::CONSOLE_ACTOR;
    }

    /**
     * @param array<string, scalar|null> $payload ids, nicknames and tournament data only, never personal data
     */
    public function record(string $action, string $subjectType, ?Uuid $subjectId, array $payload = []): void
    {
        $this->entityManager->persist(new AuditLog(
            $this->identity->next(),
            $this->actor(),
            $action,
            $subjectType,
            $subjectId,
            $payload,
            \DateTimeImmutable::createFromInterface($this->clock->now()),
        ));
    }
}

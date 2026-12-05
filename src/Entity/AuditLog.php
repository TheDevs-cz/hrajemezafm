<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Who changed what and when in the admin. The payload holds ids and nicknames only, never personal data.
 */
#[ORM\Entity]
#[ORM\Table(name: 'audit_log')]
#[ORM\Index(name: 'idx_audit_log_created_at', columns: ['created_at'])]
class AuditLog
{
    /**
     * @param array<string, scalar|null> $payload
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\Column(length: 180)]
        public private(set) string $actor,
        #[ORM\Column(length: 64)]
        public private(set) string $action,
        #[ORM\Column(length: 64)]
        public private(set) string $subjectType,
        #[ORM\Column(type: UuidType::NAME, nullable: true)]
        public private(set) ?Uuid $subjectId,
        #[ORM\Column(type: Types::JSON)]
        public private(set) array $payload,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $createdAt,
    ) {
    }
}

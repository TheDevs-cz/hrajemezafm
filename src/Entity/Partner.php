<?php

declare(strict_types=1);

namespace App\Entity;

use App\Event\LogoReleased;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Partner of an edition, shared by both games.
 */
#[ORM\Entity]
#[ORM\Table(name: 'partner')]
#[ORM\Index(name: 'idx_partner_edition_position', columns: ['edition_id', 'position'])]
class Partner implements EntityWithEvents
{
    use HasEvents;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\ManyToOne(targetEntity: Edition::class)]
        #[ORM\JoinColumn(name: 'edition_id', referencedColumnName: 'id', nullable: false)]
        public private(set) Edition $edition,
        #[ORM\Column(length: 120)]
        public private(set) string $name,
        #[ORM\Column(length: 255, nullable: true)]
        public private(set) ?string $url,
        /** Public path under public/, e.g. „uploads/partners/….png“. */
        #[ORM\Column(length: 255, nullable: true)]
        public private(set) ?string $logo,
        #[ORM\Column(length: 10, enumType: PartnerType::class)]
        public private(set) PartnerType $type,
        #[ORM\Column]
        public private(set) int $position,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * Called right before the partner is removed: its logo file is deleted after the transaction commits.
     */
    public function release(): void
    {
        if (null !== $this->logo) {
            $this->recordThat(new LogoReleased($this->logo));
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Tournament\GroupLetter;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Position 1–6 of a player in a group, created by the draw. The position decides the schedule and the last tie-break.
 */
#[ORM\Entity]
#[ORM\Table(name: 'group_slot')]
#[ORM\UniqueConstraint(name: 'uniq_group_slot_position', columns: ['competition_id', 'group_letter', 'position'])]
#[ORM\UniqueConstraint(name: 'uniq_group_slot_player', columns: ['competition_id', 'player_id'])]
class GroupSlot
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\ManyToOne(targetEntity: Competition::class, inversedBy: 'slots')]
        #[ORM\JoinColumn(name: 'competition_id', referencedColumnName: 'id', nullable: false)]
        public private(set) Competition $competition,
        #[ORM\Column(length: 1, enumType: GroupLetter::class)]
        public private(set) GroupLetter $groupLetter,
        #[ORM\Column(type: Types::SMALLINT)]
        public private(set) int $position,
        #[ORM\ManyToOne(targetEntity: Player::class)]
        #[ORM\JoinColumn(name: 'player_id', referencedColumnName: 'id', nullable: false)]
        public private(set) Player $player,
    ) {
    }
}

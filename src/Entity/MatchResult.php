<?php

declare(strict_types=1);

namespace App\Entity;

use App\Tournament\Bracket\BracketResult;
use App\Tournament\Score;
use App\Tournament\TieWinner;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * An entered score. Group keys are „A1“…„D15“ (letter + match number), bracket keys „q1“…„t“.
 * Participants are never stored: they follow from the group slots and the ranking snapshot.
 */
#[ORM\Entity]
#[ORM\Table(name: 'match_result')]
#[ORM\UniqueConstraint(name: 'uniq_match_result_key', columns: ['competition_id', 'stage', 'match_key'])]
class MatchResult
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\ManyToOne(targetEntity: Competition::class, inversedBy: 'results')]
        #[ORM\JoinColumn(name: 'competition_id', referencedColumnName: 'id', nullable: false)]
        public private(set) Competition $competition,
        #[ORM\Column(length: 10, enumType: MatchStage::class)]
        public private(set) MatchStage $stage,
        #[ORM\Column(length: 3)]
        public private(set) string $matchKey,
        #[ORM\Column(type: Types::SMALLINT)]
        public private(set) int $homeScore,
        #[ORM\Column(type: Types::SMALLINT)]
        public private(set) int $awayScore,
        #[ORM\Column(length: 4, nullable: true, enumType: TieWinner::class)]
        public private(set) ?TieWinner $tieWinner,
        #[ORM\Column(length: 180, nullable: true)]
        public private(set) ?string $recordedBy,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $recordedAt,
    ) {
    }

    public function change(int $homeScore, int $awayScore, ?TieWinner $tieWinner, ?string $recordedBy, \DateTimeImmutable $now): void
    {
        $this->homeScore = $homeScore;
        $this->awayScore = $awayScore;
        $this->tieWinner = $tieWinner;
        $this->recordedBy = $recordedBy;
        $this->recordedAt = $now;
    }

    public function score(): Score
    {
        return new Score($this->homeScore, $this->awayScore);
    }

    public function bracketResult(): BracketResult
    {
        return new BracketResult($this->homeScore, $this->awayScore, $this->tieWinner);
    }
}

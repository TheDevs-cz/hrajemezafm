<?php

declare(strict_types=1);

namespace App\Command\RecordGroupResult;

use App\Exception\InvalidScore;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use App\Service\Identity\ProvideIdentity;
use App\Tournament\Score;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RecordGroupResultHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RecordGroupResultCommand $command): void
    {
        if (null === $command->homeScore || null === $command->awayScore) {
            throw new InvalidScore();
        }
        $score = new Score($command->homeScore, $command->awayScore);

        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);
        $competition->recordGroupResult(
            $command->group,
            $command->matchNumber,
            $score,
            $this->audit->actor(),
            $this->identity,
            \DateTimeImmutable::createFromInterface($this->clock->now()),
        );

        $this->audit->record('group_result.recorded', 'competition', $competition->id, [
            'game' => $command->game->value,
            'match' => $command->group->value.$command->matchNumber,
            'score' => $score->home.':'.$score->away,
        ]);
    }
}

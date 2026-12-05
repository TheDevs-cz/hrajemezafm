<?php

declare(strict_types=1);

namespace App\Command\RecordBracketResult;

use App\Exception\InvalidScore;
use App\Repository\CompetitionRepository;
use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use App\Service\Identity\ProvideIdentity;
use App\Tournament\Bracket\BracketResult;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RecordBracketResultHandler
{
    public function __construct(
        private EditionRepository $editions,
        private CompetitionRepository $competitions,
        private AuditTrail $audit,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RecordBracketResultCommand $command): void
    {
        if (null === $command->homeScore || null === $command->awayScore) {
            throw new InvalidScore();
        }
        $result = new BracketResult($command->homeScore, $command->awayScore, $command->tieWinner);

        $competition = $this->competitions->get($this->editions->lockActiveForWrite(), $command->game);
        $competition->recordBracketResult(
            $command->bracket,
            $command->key,
            $result,
            $this->audit->actor(),
            $this->identity,
            \DateTimeImmutable::createFromInterface($this->clock->now()),
        );

        $this->audit->record('bracket_result.recorded', 'competition', $competition->id, [
            'game' => $command->game->value,
            'bracket' => $command->bracket->value,
            'match' => $command->key->value,
            'score' => $result->home.':'.$result->away,
            'tie_winner' => $result->isDraw() ? $result->tieWinner?->value : null,
        ]);
    }
}

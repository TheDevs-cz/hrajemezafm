<?php

declare(strict_types=1);

namespace App\Console;

use App\Exception\DomainError;
use App\Service\Demo\DemoTournament;
use App\Tournament\Game;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:demo:random-bracket-results', description: 'Enter random results for every open bracket match (needs APP_TEST_TOOLS=1)')]
final readonly class DemoRandomBracketResultsCommand
{
    public function __construct(
        private DemoTournament $demo,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'fifa or nhl')]
        Game $game,
    ): int {
        if (!$this->demo->isEnabled()) {
            $io->error('Test tools are disabled. Set APP_TEST_TOOLS=1 on a test instance.');

            return Command::FAILURE;
        }

        try {
            $this->demo->randomBracketResults($game);
            $io->success('Oba pavouky mají náhodné výsledky.');
        } catch (DomainError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}

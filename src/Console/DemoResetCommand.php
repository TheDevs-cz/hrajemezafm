<?php

declare(strict_types=1);

namespace App\Console;

use App\Exception\DomainError;
use App\Service\Demo\DemoTournament;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:demo:reset', description: 'Delete all players, results and partners of the active edition (needs APP_TEST_TOOLS=1)')]
final readonly class DemoResetCommand
{
    public function __construct(
        private DemoTournament $demo,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
    ): int {
        if (!$this->demo->isEnabled()) {
            $io->error('Test tools are disabled. Set APP_TEST_TOOLS=1 on a test instance.');

            return Command::FAILURE;
        }

        try {
            $this->demo->reset();
            $io->success('Data jsou obnovená do výchozího stavu.');
        } catch (DomainError $error) {
            $io->error($error->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}

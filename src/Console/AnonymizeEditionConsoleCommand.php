<?php

declare(strict_types=1);

namespace App\Console;

use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:gdpr:anonymize-edition', description: 'Wipe personal data (name, e-mail, phone, age, note, custom team) of all players of an edition')]
final class AnonymizeEditionConsoleCommand
{
    use HandleTrait;

    public function __construct(MessageBusInterface $commandBus)
    {
        $this->messageBus = $commandBus;
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Edition slug, e.g. zimni-edice-2027')]
        string $slug,
    ): int {
        /** @var int $count */
        $count = $this->handle(new AnonymizeEditionCommand($slug));
        $io->success(sprintf('Anonymised %d players of edition "%s".', $count, $slug));

        return Command::SUCCESS;
    }
}

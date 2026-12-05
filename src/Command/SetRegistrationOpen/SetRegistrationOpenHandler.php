<?php

declare(strict_types=1);

namespace App\Command\SetRegistrationOpen;

use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SetRegistrationOpenHandler
{
    public function __construct(
        private EditionRepository $editions,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(SetRegistrationOpenCommand $command): void
    {
        $edition = $this->editions->lockActiveForWrite();
        $edition->setRegistrationOpen($command->open);

        $this->audit->record('edition.registration_toggled', 'edition', $edition->id, ['open' => $command->open]);
    }
}

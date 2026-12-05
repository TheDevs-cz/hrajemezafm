<?php

declare(strict_types=1);

namespace App\Command\DeletePartner;

use App\Repository\EditionRepository;
use App\Repository\PartnerRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeletePartnerHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PartnerRepository $partners,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(DeletePartnerCommand $command): void
    {
        $partner = $this->partners->getInEdition($this->editions->lockActiveForWrite(), $command->partnerId);

        $this->audit->record('partner.deleted', 'partner', $partner->id, ['name' => $partner->name]);
        $partner->release();
        $this->partners->remove($partner);
    }
}

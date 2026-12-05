<?php

declare(strict_types=1);

namespace App\Command\SetPaymentDetails;

use App\Repository\EditionRepository;
use App\Service\Audit\AuditTrail;
use App\Service\Payment\BankAccount;
use App\Service\Text\Text;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Players who already received the account keep it: a changed account is not sent again automatically.
 */
#[AsMessageHandler]
final readonly class SetPaymentDetailsHandler
{
    public function __construct(
        private EditionRepository $editions,
        private AuditTrail $audit,
    ) {
    }

    public function __invoke(SetPaymentDetailsCommand $command): void
    {
        $edition = $this->editions->lockActiveForWrite();
        $account = BankAccount::parse($command->account);
        $note = Text::nullIfBlank($command->note);

        $edition->setPaymentDetails($account->display, $note);

        $this->audit->record('edition.payment_details_set', 'edition', $edition->id, ['account' => $account->display, 'note' => $note]);
    }
}

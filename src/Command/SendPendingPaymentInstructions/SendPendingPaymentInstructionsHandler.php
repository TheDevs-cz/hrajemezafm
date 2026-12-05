<?php

declare(strict_types=1);

namespace App\Command\SendPendingPaymentInstructions;

use App\Exception\PaymentAccountMissing;
use App\Repository\EditionRepository;
use App\Repository\PlayerRepository;
use App\Service\Audit\AuditTrail;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Records PaymentInstructionsRequested for every player still waiting for the account. The e-mails are queued after
 * commit by SendPaymentInstructionsEmail, which also marks the player, so a second run sends nothing.
 */
#[AsMessageHandler]
final readonly class SendPendingPaymentInstructionsHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PlayerRepository $players,
        private AuditTrail $audit,
    ) {
    }

    /**
     * @return int number of players the e-mail goes to
     */
    public function __invoke(SendPendingPaymentInstructionsCommand $command): int
    {
        $edition = $this->editions->lockActiveForWrite();
        if (null === $edition->paymentAccount) {
            throw new PaymentAccountMissing();
        }

        $count = 0;
        foreach ($this->players->listAwaitingPaymentInstructions($edition) as $player) {
            if ($player->requestPaymentInstructions()) {
                ++$count;
            }
        }

        $this->audit->record('edition.payment_instructions_sent', 'edition', $edition->id, ['players' => $count]);

        return $count;
    }
}

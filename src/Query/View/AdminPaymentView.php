<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * „Platební údaje“ in the settings tab.
 */
final readonly class AdminPaymentView
{
    public function __construct(
        public ?string $account,
        public ?string $note,
        /** Reserved players of the edition (both games) who have not received the account yet. */
        public int $pendingCount,
    ) {
    }

    public function canSend(): bool
    {
        return null !== $this->account && $this->pendingCount > 0;
    }
}

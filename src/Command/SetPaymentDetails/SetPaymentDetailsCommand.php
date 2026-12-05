<?php

declare(strict_types=1);

namespace App\Command\SetPaymentDetails;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Bank account and payment note of the active edition, as typed in „Nastavení“.
 */
final readonly class SetPaymentDetailsCommand
{
    public function __construct(
        #[Assert\Length(max: 64, maxMessage: 'Číslo účtu může mít nejvýš {{ limit }} znaků.')]
        public string $account,
        #[Assert\Length(max: 200, maxMessage: 'Poznámka k platbě může mít nejvýš {{ limit }} znaků.')]
        public ?string $note,
    ) {
    }
}

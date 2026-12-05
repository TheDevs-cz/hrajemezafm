<?php

declare(strict_types=1);

namespace App\Command\DeletePartner;

use Symfony\Component\Uid\Uuid;

final readonly class DeletePartnerCommand
{
    public function __construct(
        public Uuid $partnerId,
    ) {
    }
}

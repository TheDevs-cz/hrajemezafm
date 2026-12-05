<?php

declare(strict_types=1);

namespace App\Query\View;

use App\Entity\PartnerType;

final readonly class PartnerView
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $url,
        /** Public path for asset(), e.g. „uploads/partners/….png“. */
        public ?string $logo,
        public PartnerType $type,
    ) {
    }
}

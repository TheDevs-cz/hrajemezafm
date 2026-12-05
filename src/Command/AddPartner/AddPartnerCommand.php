<?php

declare(strict_types=1);

namespace App\Command\AddPartner;

use App\Entity\PartnerType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class AddPartnerCommand
{
    public function __construct(
        #[Assert\Length(max: 120, maxMessage: 'Název partnera může mít nejvýš {{ limit }} znaků.')]
        public string $name,
        #[Assert\Length(max: 240, maxMessage: 'Adresa webu může mít nejvýš {{ limit }} znaků.')]
        public ?string $url,
        public PartnerType $type,
        public ?\SplFileInfo $logo,
    ) {
    }
}

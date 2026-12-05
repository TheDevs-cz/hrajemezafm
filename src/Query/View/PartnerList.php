<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * Footer partners: the first title partner and everybody else. Both empty = show the placeholders.
 */
final readonly class PartnerList
{
    /**
     * @param list<PartnerView> $partners
     */
    public function __construct(
        public ?PartnerView $title,
        public array $partners,
    ) {
    }
}

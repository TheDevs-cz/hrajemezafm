<?php

declare(strict_types=1);

namespace App\Query\View;

/**
 * Tab „Losování“.
 */
final readonly class AdminDrawView
{
    /**
     * @param list<GroupTable> $groups drawn groups in position order (empty before the draw)
     */
    public function __construct(
        public bool $drawn,
        /** Exactly 24 players and not drawn yet. */
        public bool $canDraw,
        /** „Chybí ještě 3 hráči do 24.“ / „Pozor: 2 hráči ještě nezaplatili. Losovat jde i tak.“ / „Všech 24 hráčů je přihlášeno a zaplaceno.“ … */
        public string $statusNote,
        /** Green note (24 players, all paid) vs yellow. */
        public bool $statusOk,
        public array $groups,
        /** „Smaže se i 12 zapsaných výsledků. Opravdu?“ or „Opravdu zrušit losování?“. */
        public string $cancelConfirmation,
    ) {
    }
}

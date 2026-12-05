<?php

declare(strict_types=1);

namespace App\Service\Mail;

use App\Entity\Player;

/**
 * Template variables for the e-mails about a player. Scalars only: the rendered message goes through the queue.
 */
final class PlayerMailContext
{
    public const string PAYMENT_ACCOUNT_PENDING = 'Platební údaje ti pošleme v dalším e-mailu.';

    /**
     * @return array<string, string|int|bool|null>
     */
    public static function of(Player $player): array
    {
        $edition = $player->edition;

        return [
            'nickname' => $player->displayName(),
            'game' => $player->competition->game->label(),
            'teamName' => $player->teamName(),
            'editionName' => $edition->name,
            'eventDate' => $edition->eventDate->format('j. n. Y'),
            'venue' => $edition->venue,
            'entryFeeCzk' => $edition->entryFeeCzk,
            'variableSymbol' => $player->registrationNumber,
            'paymentAccount' => $edition->paymentAccount,
            'paymentNote' => $edition->paymentNote,
            'paymentAccountPending' => self::PAYMENT_ACCOUNT_PENDING,
            'minor' => $player->isMinor(),
        ];
    }
}

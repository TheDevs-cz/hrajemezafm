<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Command\CancelPlayerPayment\CancelPlayerPaymentCommand;
use App\Command\MarkPlayerPaid\MarkPlayerPaidCommand;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * „Zaplaceno ✓“ / „Zrušit platbu“ (field `zaplaceno` = 1 / 0).
 */
#[Route('/admin/hraci/{id}/platba', name: 'admin_player_payment', methods: ['POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class PlayerPaymentController extends PlayersTabController
{
    public function __invoke(Request $request, string $id): RedirectResponse
    {
        $player = $this->player($request, $id);
        $paid = $request->request->getBoolean('zaplaceno');
        $playerId = self::uuid($player->id);

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => $paid ? new MarkPlayerPaidCommand($playerId) : new CancelPlayerPaymentCommand($playerId),
            $paid
                ? sprintf('%s: označeno jako zaplaceno, tým je obsazený.', $player->nickname)
                : sprintf('%s: platba zrušena, tým je zpět v rezervaci.', $player->nickname),
            $this->playersUrl($request, $player->id),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Command\DeletePlayer\DeletePlayerCommand;
use App\Entity\AdminUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET shows the inline confirmation „Opravdu smazat?“ in the list, POST deletes.
 */
#[Route('/admin/hraci/{id}/smazat', name: 'admin_player_delete', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class PlayerDeleteController extends PlayersTabController
{
    public function __invoke(Request $request, string $id): Response
    {
        $player = $this->player($request, $id);
        if (!$request->isMethod('POST')) {
            return $this->renderPlayers($request, deleting: $player);
        }

        $playerId = self::uuid($player->id);

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new DeletePlayerCommand($playerId),
            sprintf('%s byl smazán, tým je znovu volný.', $player->nickname),
            $this->playersUrl($request),
            onError: $this->playersUrl($request, $player->id),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Command\EditPlayer\EditPlayerCommand;
use App\Entity\AdminUser;
use App\Exception\InvalidAge;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET opens the edit panel under the player's row, POST saves it.
 */
#[Route('/admin/hraci/{id}/upravit', name: 'admin_player_edit', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class PlayerEditController extends PlayersTabController
{
    public function __invoke(Request $request, string $id): Response
    {
        $player = $this->player($request, $id);
        if (!$request->isMethod('POST')) {
            return $this->renderPlayers($request, editing: $player);
        }

        $form = $request->request;
        $playerId = self::uuid($player->id);
        $team = $form->getString('tym');
        $nickname = trim($form->getString('prezdivka'));
        $oldInput = $form->all();
        unset($oldInput[self::CSRF_FIELD]);

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new EditPlayerCommand(
                playerId: $playerId,
                nickname: $form->getString('prezdivka'),
                note: $form->getString('popisek'),
                firstName: $form->getString('jmeno'),
                lastName: $form->getString('prijmeni'),
                email: $form->getString('email'),
                phone: $form->getString('telefon'),
                age: self::age($form->getString('vek')),
                parentalConsent: $form->getBoolean('souhlas_rodice'),
                teamCode: self::CUSTOM_TEAM === $team ? null : $team,
                customTeam: self::CUSTOM_TEAM === $team,
                customTeamName: $form->getString('vlastni_tym'),
                customTeamLogo: self::uploadedLogo($request, 'logo'),
                removeCustomTeamLogo: $form->getBoolean('odebrat_logo'),
                seeded: $form->getBoolean('nasazeny'),
            ),
            sprintf('Změny u hráče %s jsou uložené.', $nickname),
            $this->playersUrl($request, $player->id),
            onError: $this->tabUrl('admin_player_edit', $this->game($request), ['id' => $player->id], 'hrac-'.$player->id),
            oldInput: $oldInput,
        );
    }

    private static function age(string $value): ?int
    {
        $value = trim($value);
        if ('' === $value) {
            return null;
        }
        if (!ctype_digit($value) || \strlen($value) > 3) {
            throw new InvalidAge();
        }

        return (int) $value;
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\Admin\Bracket;

use App\Command\DeleteBracketResult\DeleteBracketResultCommand;
use App\Command\RecordBracketResult\RecordBracketResultCommand;
use App\Controller\Admin\AdminController;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use App\Tournament\TieWinner;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Saves a bracket result or deletes it (button `smazat`). Both clear the downstream matches.
 */
#[Route('/admin/pavouk/{bracket}/{key}', name: 'admin_bracket_result', requirements: ['bracket' => 'main|losers', 'key' => 'q[1-4]|s[12]|f|t'], methods: ['POST'])]
final class BracketResultController extends AdminController
{
    public function __invoke(Request $request, string $bracket, string $key): RedirectResponse
    {
        $game = $this->game($request);
        $type = BracketType::from($bracket);
        $matchKey = BracketKey::from($key);
        $bracketParameter = BracketType::Losers === $type ? ['pavouk' => BracketController::LOSERS] : [];
        $board = $this->tabUrl('admin_bracket', $game, $bracketParameter, 'pavouk');
        $panel = $this->tabUrl('admin_bracket', $game, [...$bracketParameter, 'zapas' => $matchKey->value], 'zapis');

        if ($request->request->has('smazat')) {
            return $this->dispatchAndRedirect(
                $request,
                static fn (): object => new DeleteBracketResultCommand($game, $type, $matchKey),
                'Výsledek smazán.',
                $board,
                onError: $panel,
            );
        }

        $home = self::score($request, 'domaci');
        $away = self::score($request, 'hoste');
        $tieWinner = TieWinner::tryFrom($request->request->getString('vitez'));

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new RecordBracketResultCommand($game, $type, $matchKey, $home, $away, $tieWinner),
            'Výsledek uložen, vítěz postoupil dál.',
            $board,
            onError: $panel,
            oldInput: [
                'domaci' => $request->request->getString('domaci'),
                'hoste' => $request->request->getString('hoste'),
                'vitez' => $request->request->getString('vitez'),
            ],
        );
    }
}

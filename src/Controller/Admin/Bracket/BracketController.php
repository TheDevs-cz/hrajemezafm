<?php

declare(strict_types=1);

namespace App\Controller\Admin\Bracket;

use App\Controller\Admin\AdminController;
use App\Tournament\Bracket\BracketKey;
use App\Tournament\Bracket\BracketType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tab „Pavouk“. `?pavouk=porazeni` selects the losers bracket, `?zapas=q1` opens the result panel of a match.
 */
#[Route('/admin/pavouk', name: 'admin_bracket', methods: ['GET'])]
final class BracketController extends AdminController
{
    public const string LOSERS = 'porazeni';

    public function __invoke(Request $request): Response
    {
        $view = $this->query()->brackets($this->game($request));
        $type = self::bracketType($request);
        $board = BracketType::Losers === $type ? $view->losers : $view->main;
        $key = BracketKey::tryFrom($request->query->getString('zapas'));
        $selected = null !== $key && $view->groupsClosed ? $board->match($key) : null;

        return $this->renderTab('admin/bracket.html.twig', $request, 'bracket', [
            'brackets' => $view,
            'bracket_type' => $type->value,
            'bracket_param' => BracketType::Losers === $type ? self::LOSERS : null,
            'board' => $board,
            'selected' => null !== $selected && $selected->ready ? $selected : null,
        ]);
    }

    public static function bracketType(Request $request): BracketType
    {
        return self::LOSERS === $request->query->getString('pavouk') ? BracketType::Losers : BracketType::Main;
    }
}

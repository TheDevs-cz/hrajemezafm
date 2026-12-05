<?php

declare(strict_types=1);

namespace App\Controller\Admin\Players;

use App\Controller\Admin\AdminController;
use App\Exception\PlayerNotFound;
use App\Query\View\AdminPlayerRow;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tab „Hráči“. The edit panel and the delete confirmation are states of the same list, so they work without JS.
 */
abstract class PlayersTabController extends AdminController
{
    public const string CUSTOM_TEAM = '__custom';

    protected function renderPlayers(Request $request, ?AdminPlayerRow $editing = null, ?AdminPlayerRow $deleting = null): Response
    {
        $game = $this->game($request);

        return $this->renderTab('admin/players.html.twig', $request, 'players', [
            'players' => $this->query()->players($game),
            'editing' => $editing,
            'deleting' => $deleting,
            'team_options' => null !== $editing ? $this->query()->teamOptions($game, self::uuid($editing->id)) : [],
            'drawn' => null !== $this->query()->stats($game)->played,
            'custom_team' => self::CUSTOM_TEAM,
        ]);
    }

    protected function player(Request $request, string $id): AdminPlayerRow
    {
        try {
            return $this->query()->player($this->game($request), self::uuid($id));
        } catch (PlayerNotFound) {
            throw $this->createNotFoundException();
        }
    }

    protected function playersUrl(Request $request, ?string $playerId = null): string
    {
        return $this->tabUrl('admin_players', $this->game($request), [], null !== $playerId ? 'hrac-'.$playerId : null);
    }
}

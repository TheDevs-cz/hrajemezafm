<?php

declare(strict_types=1);

namespace App\Controller\Admin\Results;

use App\Controller\Admin\AdminController;
use App\Query\View\AdminGroupResults;
use App\Query\View\GroupMatchView;
use App\Tournament\GroupLetter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tab „Výsledky“: the 3-step wizard. The wizard state lives in the query string (`zapsat`, `skupina`, `zapas`),
 * so every step is a plain link and works without JS.
 */
#[Route('/admin/vysledky', name: 'admin_results', methods: ['GET'])]
final class ResultsController extends AdminController
{
    public function __invoke(Request $request): Response
    {
        $results = $this->query()->results($this->game($request));

        $group = null;
        $letter = GroupLetter::tryFrom(strtoupper($request->query->getString('skupina')));
        foreach ($results->groups as $candidate) {
            if ($candidate->letter === $letter) {
                $group = $candidate;
            }
        }

        return $this->renderTab('admin/results.html.twig', $request, 'results', [
            'results' => $results,
            'wizard_open' => null !== $group || $request->query->getBoolean('zapsat'),
            'group' => $group,
            'match' => self::match($group, $request->query->getInt('zapas')),
        ]);
    }

    private static function match(?AdminGroupResults $group, int $number): ?GroupMatchView
    {
        foreach ($group->matches ?? [] as $match) {
            if ($match->number === $number) {
                return $match;
            }
        }

        return null;
    }
}

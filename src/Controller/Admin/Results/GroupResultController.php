<?php

declare(strict_types=1);

namespace App\Controller\Admin\Results;

use App\Command\DeleteGroupResult\DeleteGroupResultCommand;
use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Controller\Admin\AdminController;
use App\Query\View\GroupMatchView;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Saves a group result („Uložit výsledek“) or deletes it (button `smazat`). After a save the wizard moves to the
 * next unplayed match after this one in the same group (prototype rule).
 */
#[Route('/admin/vysledky/{group}/{number}', name: 'admin_group_result', requirements: ['group' => '[A-D]', 'number' => '\d{1,2}'], methods: ['POST'])]
final class GroupResultController extends AdminController
{
    public function __invoke(Request $request, string $group, int $number): RedirectResponse
    {
        $game = $this->game($request);
        $letter = GroupLetter::from($group);
        if ($number < 1 || $number > GroupSchedule::MATCH_COUNT) {
            throw $this->createNotFoundException();
        }

        $match = null;
        $next = null;
        foreach ($this->query()->results($game)->groups as $groupResults) {
            if ($groupResults->letter === $letter) {
                $match = $groupResults->matches[$number - 1] ?? null;
                $next = $groupResults->nextUnplayedAfter($number);
            }
        }

        $here = $this->tabUrl('admin_results', $game, ['skupina' => $letter->value, 'zapas' => $number], 'vysledek');

        if ($request->request->has('smazat')) {
            return $this->dispatchAndRedirect(
                $request,
                static fn (): object => new DeleteGroupResultCommand($game, $letter, $number),
                'Výsledek smazán.',
                $here,
            );
        }

        $home = self::score($request, 'domaci');
        $away = self::score($request, 'hoste');

        return $this->dispatchAndRedirect(
            $request,
            static fn (): object => new RecordGroupResultCommand($game, $letter, $number, $home, $away),
            self::savedMessage($match, $home, $away),
            null !== $next
                ? $this->tabUrl('admin_results', $game, ['skupina' => $letter->value, 'zapas' => $next->number], 'vysledek')
                : $this->tabUrl('admin_results', $game, ['skupina' => $letter->value], 'zapis'),
            onError: $here,
            oldInput: ['domaci' => $request->request->getString('domaci'), 'hoste' => $request->request->getString('hoste')],
        );
    }

    private static function savedMessage(?GroupMatchView $match, ?int $home, ?int $away): string
    {
        return sprintf(
            'Uloženo: %s %d:%d %s. Tabulka na webu je aktualizovaná.',
            $match->home->label ?? '',
            $home,
            $away,
            $match->away->label ?? '',
        );
    }
}

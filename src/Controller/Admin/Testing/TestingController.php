<?php

declare(strict_types=1);

namespace App\Controller\Admin\Testing;

use App\Entity\AdminUser;
use App\Exception\CompetitionNotDrawn;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET shows the helper buttons, POST runs one of them (field `akce`) for the selected competition.
 */
#[Route('/admin/testovani', name: 'admin_testing', methods: ['GET', 'POST'])]
#[IsGranted(AdminUser::ROLE_ADMIN)]
final class TestingController extends TestingTabController
{
    public function __invoke(Request $request): Response
    {
        $this->assertEnabled();
        if (!$request->isMethod('POST')) {
            return $this->renderTesting($request);
        }

        $game = $this->game($request);
        $demo = $this->demo();
        $action = $request->request->getString('akce');

        $operation = match ($action) {
            'hraci' => static fn (): int => $demo->fillPlayers($game),
            'zaplatit' => static fn () => $demo->payAll($game),
            'skupiny' => static function () use ($demo, $game): void {
                try {
                    $demo->randomGroupResults($game);
                } catch (CompetitionNotDrawn) {
                    throw new DemoStepRefused('Nejdřív rozlosuj skupiny.');
                }
            },
            'pavouky' => static fn () => $demo->randomBracketResults($game),
            default => throw $this->createNotFoundException(),
        };
        $success = match ($action) {
            'hraci' => 'Doplněno demo hráčů do 24.',
            'zaplatit' => 'Všichni hráči jsou označení jako zaplacení.',
            'skupiny' => 'Všech 60 zápasů má náhodný výsledek.',
            default => 'Oba pavouky mají náhodné výsledky.',
        };

        return $this->runAndRedirect($request, $operation, $success, $this->tabUrl('admin_testing', $game));
    }
}

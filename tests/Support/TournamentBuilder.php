<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Command\CloseGroups\CloseGroupsCommand;
use App\Command\DrawGroups\DrawGroupsCommand;
use App\Command\EditPlayer\EditPlayerCommand;
use App\Command\RecordGroupResult\RecordGroupResultCommand;
use App\Command\RegisterPlayer\RegisterPlayerCommand;
use App\Command\RegisterPlayer\RegistrationResult;
use App\Query\AdminDashboardQuery;
use App\Query\PublicTournamentQuery;
use App\Tournament\Game;
use App\Tournament\GroupLetter;
use App\Tournament\GroupSchedule;
use Symfony\Component\Uid\Uuid;

/**
 * Builds tournament states through the real command bus.
 */
final class TournamentBuilder
{
    private static int $sequence = 0;

    public function __construct(
        private readonly IntegrationTestCase $test,
    ) {
    }

    /**
     * @param array<string, mixed> $overrides named arguments of RegisterPlayerCommand
     */
    public static function registration(Game $game, array $overrides = []): RegisterPlayerCommand
    {
        $n = ++self::$sequence;

        return new RegisterPlayerCommand(...[
            'game' => $game,
            'firstName' => 'Jan',
            'lastName' => 'Novák',
            'email' => sprintf('hrac%d@example.test', $n),
            'phone' => '777 000 000',
            'age' => 25,
            'nickname' => 'Hrac'.$n,
            'teamCode' => null,
            'customTeam' => false,
            'customTeamName' => null,
            'parentalConsent' => false,
            'gdprConsent' => true,
            ...$overrides,
        ]);
    }

    /**
     * Registers a player on the given catalog team, or on the first free one.
     *
     * @param array<string, mixed> $overrides
     */
    public function register(Game $game, ?string $teamCode = null, array $overrides = []): Uuid
    {
        $teamCode ??= $this->test->serviceOf(PublicTournamentQuery::class)->freeTeams($game)[0]->code;

        /** @var RegistrationResult $result */
        $result = $this->test->dispatchCommand(self::registration($game, ['teamCode' => $teamCode, ...$overrides]));

        return $result->playerId;
    }

    /**
     * @return list<Uuid>
     */
    public function fill(Game $game, int $count = 24): array
    {
        $ids = [];
        for ($i = 0; $i < $count; ++$i) {
            $ids[] = $this->register($game);
        }

        return $ids;
    }

    public function seed(Game $game, Uuid $playerId): void
    {
        $row = $this->test->serviceOf(AdminDashboardQuery::class)->player($game, $playerId);

        $this->test->dispatchCommand(new EditPlayerCommand(
            playerId: $playerId,
            nickname: $row->nickname,
            note: $row->note,
            firstName: $row->firstName,
            lastName: $row->lastName,
            email: (string) $row->email,
            phone: $row->phone,
            age: $row->age,
            parentalConsent: $row->parentalConsent,
            teamCode: $row->teamCode,
            customTeam: null === $row->teamCode,
            customTeamName: $row->customTeamName,
            customTeamLogo: null,
            removeCustomTeamLogo: false,
            seeded: true,
        ));
    }

    public function draw(Game $game): void
    {
        $this->test->dispatchCommand(new DrawGroupsCommand($game));
    }

    /**
     * @param (\Closure(GroupLetter, int): array{int, int})|null $score home and away goals per group and match number;
     *                                                                  defaults to a home win 1:0
     */
    public function playGroups(Game $game, ?\Closure $score = null, int $skip = 0): void
    {
        $score ??= static fn (): array => [1, 0];
        $matches = 0;
        foreach (GroupLetter::cases() as $group) {
            foreach (GroupSchedule::matches() as $match) {
                if ($matches++ < $skip) {
                    continue;
                }
                [$home, $away] = $score($group, $match->number);
                $this->test->dispatchCommand(new RecordGroupResultCommand($game, $group, $match->number, $home, $away));
            }
        }
    }

    /**
     * 24 players, drawn, all 60 results entered and the groups closed.
     */
    public function closedGroups(Game $game): void
    {
        $this->fill($game);
        $this->draw($game);
        $this->playGroups($game);
        $this->test->dispatchCommand(new CloseGroupsCommand($game));
    }
}

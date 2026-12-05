<?php

declare(strict_types=1);

namespace App\Tournament\Bracket;

use App\Tournament\GroupLetter;

/**
 * Derives the participants, winners and losers of a bracket from the closed group rankings and the stored results
 * (prototype `ES.bracket`).
 */
final readonly class BracketResolver
{
    /**
     * @param array<string, list<string>>|null $groupRankings player ids by group letter, 1st..6th; null while groups are open
     * @param array<string, BracketResult>     $results       stored results keyed by BracketKey value
     */
    public static function resolve(BracketType $type, ?array $groupRankings, array $results): BracketView
    {
        $first = $type->firstRank();
        $seed = static fn (GroupLetter $group, int $rank): Participant => new Participant(
            null === $groupRankings ? null : $groupRankings[$group->value][$rank - 1],
            sprintf('%d. místo (%s)', $rank, $group->value),
        );

        $matches = [];
        $add = static function (BracketKey $key, Participant $home, Participant $away) use ($type, $results, &$matches): BracketMatchView {
            $result = $results[$key->value] ?? null;
            $ready = $home->isKnown() && $away->isKnown();
            $winner = $loser = null;
            if (null !== $result && $ready) {
                [$winner, $loser] = $result->homeWins() ? [$home, $away] : [$away, $home];
            }

            return $matches[$key->value] = new BracketMatchView($key, $key->name($type), $home, $away, $ready, $result, $winner?->playerId, $loser?->playerId);
        };
        $winnerOf = static fn (BracketMatchView $match, string $label): Participant => self::side($match, $match->winnerId, $label);
        $loserOf = static fn (BracketMatchView $match, string $label): Participant => self::side($match, $match->loserId, $label);

        $q1 = $add(BracketKey::Q1, $seed(GroupLetter::A, $first), $seed(GroupLetter::B, $first + 1));
        $q2 = $add(BracketKey::Q2, $seed(GroupLetter::C, $first), $seed(GroupLetter::D, $first + 1));
        $q3 = $add(BracketKey::Q3, $seed(GroupLetter::B, $first), $seed(GroupLetter::A, $first + 1));
        $q4 = $add(BracketKey::Q4, $seed(GroupLetter::D, $first), $seed(GroupLetter::C, $first + 1));
        $s1 = $add(BracketKey::S1, $winnerOf($q1, 'Vítěz ČF 1'), $winnerOf($q2, 'Vítěz ČF 2'));
        $s2 = $add(BracketKey::S2, $winnerOf($q3, 'Vítěz ČF 3'), $winnerOf($q4, 'Vítěz ČF 4'));
        $final = $add(BracketKey::F, $winnerOf($s1, 'Vítěz SF 1'), $winnerOf($s2, 'Vítěz SF 2'));
        $third = $add(BracketKey::T, $loserOf($s1, 'Poražený SF 1'), $loserOf($s2, 'Poražený SF 2'));

        return new BracketView($type, $matches, $final->winnerId, $third->winnerId);
    }

    /** The participant who carries their original label forward, or a placeholder until the match is decided. */
    private static function side(BracketMatchView $match, ?string $playerId, string $placeholder): Participant
    {
        return match (true) {
            null === $playerId => new Participant(null, $placeholder),
            $match->home->playerId === $playerId => $match->home,
            default => $match->away,
        };
    }
}

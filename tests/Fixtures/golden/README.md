# Golden fixtures: eCup tournament algorithms

These fixtures were produced by running the prototype's own `ES` object (`../design/es-reference.js`, sliced verbatim into `es.cjs`) on deterministic inputs. A PHP port proves parity by feeding each fixture's `input` into its own domain code and asserting it gets exactly the `expected`.

```
node extract-es.mjs   # re-slice es.cjs from the reference file (asserts the slice is verbatim)
node generate.mjs     # rewrite fixtures/*.json (deterministic: mulberry32, master seed 20261205, no timestamps)
node crosscheck.mjs   # independent JS implementation (does not load es.cjs) recomputes all 40 scenarios
```
Running `generate.mjs` twice gives byte-identical output (checked with shasum). See `ES-API.md` for the prototype's raw data shapes.

## Files (45)
- `fixtures/scenario-01.json` … `scenario-40.json`: one competition each (24 players `p01`..`p24`, 4 groups × 6 slots).
- `fixtures/index.json`: `{scenarios: [{file, id, tags}], extra: [file names]}`. Use it as the data provider.
- `fixtures/downstream-clearing.json`, `bracket-placeholders.json`, `bracket-quirks.json`, `draw-invariants.json`.

### Scenario split
| # | groups | groupsClosed | brackets |
|---|---|---|---|
| 01–14 | complete, random (draw prob. 0.2–0.5) | yes | both fully played |
| 15–28 | complete, **crafted ties** (templates per group, see `templates`) | yes | both fully played |
| 29 | complete, crafted tie | **no** | all placeholders |
| 30 | complete, crafted tie | yes | no results (QF with ids, rest labels) |
| 31 | complete, random | yes | quarter-finals only |
| 32 | complete, crafted tie | yes | quarter-finals + s1 |
| 33–35 | complete, draw-heavy (0.6) | yes | both fully played |
| 36–40 | **partial**: 0, 10, 30, 45, 59 of 60 results entered (40 lacks only `C7`) | no | all placeholders |

Coverage across scenarios: 18 have a slot-decided tie of 3 or more players (16 of them complete and crafted). Adjacent standings pairs are decided by points 505×, goal diff 136×, goals for 37× and slot 122×. In closed scenarios, 24 slot-decided ties cross the rank 2/3 line (main vs losers bracket) and 20 cross the 4/5 line (losers bracket vs out). Drawn bracket games: 93 won by home (`w:'h'`), 98 by away (`w:'a'`). Every fully played bracket has at least one of each.

**Group assignment**: each scenario gets its own deterministic assignment instead of one shared fixed one, for wider coverage. A seeded random permutation of p01..p24 is dealt round-robin into slots, the same way the draw deals. The players that land in slot 0 get `seed:true`, and the `players[]` order is shuffled separately. Ties therefore never line up with id order. The prototype's `Math.random` draw is never used for scenarios.

## Scenario schema (`scenario-NN.json`)
```jsonc
{
  "id": "scenario-17",
  "description": "…", "tags": ["groups-complete","groups-closed","bracket-full","crafted-ties","slot-tie-3plus"],
  "templates": {"A":"cut23cycle","B":"random",…},      // how the generator built each group's results (info only)
  "input": {
    "players": [{"id":"p13","seed":false}, …],          // 24, array order deliberately != id order (info; not needed to compute)
    "groups": {"C":["p18","p05","p23","p08","p01","p06"], …},  // ordered slots, index 0..5 = slot (0-based)
    "groupResults": {"C0":{"h":0,"a":3}, …},           // key = group letter + match index 0..14 (= match number-1); h = home goals
                                                       // missing key = not entered. PLAN.md's "A1..D15" = this index + 1
    "groupsClosed": true,                              // prototype d.done
    "bracketResults": {"main":{"q1":{"h":1,"a":1,"w":"h"},…}, "los":{…}}  // only entered keys; w '' unless h==a
  },
  "expected": {
    "played": 60, "allGroupsPlayed": true, "groupsClosed": true,
    "groups": {
      "C": {
        "standings": [ {"rank":1,"id":"p01","slot":4,"played":5,"won":5,"drawn":0,"lost":0,
                        "goalsFor":16,"goalsAgainst":1,"goalDiff":15,"points":15}, … 6 rows ],
        "matches":   [ {"number":1,"key":"C0","round":1,"home":"p18","away":"p06","homeSlot":0,"awaySlot":5,
                        "result":{"h":0,"a":3} | null}, … 15 ]
      }, "A": …, "B": …, "D": …
    },
    "brackets": {
      "main": {
        "matches": {
          "q1": {"name":"Čtvrtfinále 1",
                 "home":{"id":"p12","label":"1. místo (A)"}, "away":{"id":"p14","label":"2. místo (B)"},
                 "ready":true, "result":{"h":4,"a":3,"w":""} | null, "winner":"p12" | null, "loser":"p14" | null},
          "q2"…"q4", "s1", "s2", "f", "t"
        },
        "champion": "p01" | null,          // winner of f
        "thirdPlace": "p04" | null         // winner of t
      },
      "los": { same shape; f.name = "Finále poražených", seeded from places 3 and 4 }
    }
  },
  "meta": {                                // derived from expected (info/debugging, not prototype output)
    "decidedBy": {"C":["points","points","goalDiff","goalDiff","points"], …},  // what separates rank i and i+1
    "slotDecidedTies": {"A":[{"ranks":[2,3,4],"ids":["p17","p10","p11"]},{"ranks":[5,6],"ids":["p03","p15"]}], …}
  }
}
```
Field mapping to the prototype: `played/won/drawn/lost/goalsFor/goalsAgainst/points` = `z/v/r/p/gf/ga/b`. `goalDiff` = `gf-ga`. `home`/`away` of a bracket match = prototype `a`/`b`, and `result.h` belongs to `home`. A participant always carries a `label`. When `id` is set, the label is the source group place (`"2. místo (A)"`) and it stays with the player as they advance. When `id` is null, show the label (`"Vítěz ČF 2"`, `"Poražený SF 1"`). `ready` = both ids known. Standings sort: points desc, then goal diff desc, then goals for desc, then **slot asc**. There is no head-to-head.

## Extra fixtures
- **downstream-clearing.json**: `map` (= `DOWN`), and `simulations[key] = {clears, keysAfterResave, keysAfterDelete}`. Each simulation starts from a fully entered main bracket (`startKeys`, all 8) and either re-saves the *same* result at `key` or deletes it. `otherWipes` lists the operations that reset both brackets (draw, undraw, close, reopen).
- **bracket-placeholders.json**: `states.{notDrawn, drawnNotClosed, closedNoResults, closedHalfPlayed}`. Each state has an `input` and `expected.brackets.{main,los}`, in the scenario bracket shape. `notDrawn` also gives `groupIds` (seeds in slot 0 in players[] order, the rest `null`) and pre-draw `standings` (unsorted zero rows, `id` may be `null`).
- **bracket-quirks.json**: `cases[] = {name, note, input, expected.brackets.main (subset of keys)}`. These are stored states the admin UI does not produce (see Quirks). Decide whether PHP replicates or rejects them.
- **draw-invariants.json**: `variants.{fourSeedsFront, fourSeedsScatteredArrayOrder, sixSeeds, twoSeeds, noSeeds}`. Each was checked over 200 runs with `Math.random` = `mulberry32(1000+run)` and two NHL players mixed in. Recorded: `slot0ByGroup`, `groupSizes` [6,6,6,6], `mathRandomCalls`, `restDealtToGroupsInOrder` (the group that receives the i-th shuffled non-seed: `ABCD…` with 4 seeds, `CDAB…` with 2 seeds), every player exactly once, wipes, and other game untouched. `wrongPlayerCount.{0,23,25}`: returns false, state unchanged, no RNG calls. No random outputs are stored.

## PHP data-provider sketch
```php
public static function scenarios(): iterable {
    $dir = __DIR__.'/golden/fixtures';
    foreach (json_decode(file_get_contents("$dir/index.json"), true)['scenarios'] as $s)
        yield $s['id'] => [json_decode(file_get_contents("$dir/{$s['file']}"), true)];
}
// assert: standings rows (all fields, in order), matches, bracket participants/winner/loser, champion, thirdPlace
```

## Sanity checks
1. **Recomputation from input alone**: `crosscheck.mjs` is a separate implementation that does not load `es.cjs`. It was written after reading ES, so it follows the same rules and is not a fully independent oracle. It shows that each fixture's `input` alone reproduces its `expected` for all 40 scenarios (standings, match lists, both brackets), and that the rules in `ES-API.md` are enough to do so.
2. **By hand, scenario-17 group C** (template `gd3`; slots: 0 p18, 1 p05, 2 p23, 3 p08, 4 p01, 5 p06):
   - p01: 3:0, 3:1, 3:0, 4:0, 3:0. 5 wins, 16:1, 15 pts.
   - p06: 3:0, 3:0, 3:0, 0:4, 3:0. 12:4, 12 pts.
   - p08: 1:2, 0:3, 3:0, 3:0, 0:3. 7:8, GD −1, 6 pts.
   - p23: 2:1, 0:1, 0:3, 3:0, 0:3. 5:8, GD −3, 6 pts.
   - p05: 0:3, 1:0, 0:3, 0:3, 3:0. 4:9, GD −5, 6 pts.
   - p18: 1:15, 0 pts.

   Three players tie on 6 points, and goal difference orders them p08, p23, p05. This is the reverse of their slot order (3, 2, 1), so a port that used the slot too early would fail. p23 (4th) goes to the losers bracket and p05 (5th) is out. This matches the fixture.
3. **By hand, scenario-17 main bracket**: q1 A1 p12 – B2 p14 4:3, q2 C1 p01 – D2 p09 1:1 (w h, so p01), q3 B1 p16 – A2 p17 0:3, q4 D1 p04 – C2 p06 3:1. Then s1 p12 – p01 1:1 (w a, so p01), s2 p17 – p04 1:0, f p01 – p17 4:2, champion p01, t p12 – p04 0:2, third p04. This matches.
4. **Generator asserts**: every complete scenario has played=60, and each group's played column sums to 30 (2 × entered matches for partial groups). Every bracket result was entered only when its match was `ready`, in the order q, then s, then f/t.

## Quirks of the prototype (relevant for the port)
- **No head-to-head.** The rules page says "rozdíl skóre, pak vzájemný zápas, pak víc vstřelených gólů". The code sorts points, then GD, then GF, then slot (the draw position). GF comes before slot, and head-to-head is missing.
- **Partial results**: standings simply ignore missing matches (played < 5). `played` counts keys in `results`.
- **`ES.bracket` never checks that the groups are complete.** It only checks `done`. If `done` were set with 40/60 results, it would seed from the partial standings (`bracket-quirks: closedWithPartialGroups`). Only the admin UI blocks closing below 60.
- **A drawn bracket result with `w:''` advances the AWAY side**, because the rule is `h>a || (h==a && w=='h')`. `w` is ignored when the scores differ. The UI refuses a draw without `w` and stores `w:''` for decisive scores.
- **A stored bracket result is reported even if its participants are unknown.** `result` is set but `winner`/`loser` stay null and `ready` is false. Without the DOWN clearing, a stale semi-final score would be re-attributed to a new quarter-final winner (`staleDownstreamWithoutClearing`).
- **DOWN clears even when nothing changes**: re-saving the identical q1 result wipes s1, f and t. q1/q2 also clear t (the s1 loser may change), but they keep s2.
- **When groups are not closed**, every bracket participant has `id: null`, even if group results and bracket results exist.
- **Draw**: seeds are the first 4 `seed:true` players in **players[] array order**, not id or creation order. More than 4 seeds: the extra ones are shuffled like everyone else. Fewer than 4 seeds: groups without a seed get a random player in slot 0, and dealing starts at the first empty group (`CDAB…`). The draw needs exactly 24 players of that game; paid status is not checked. Non-seeds are Fisher-Yates shuffled and dealt round-robin A→D, so slot k of every group is filled in the same pass.
- **Labels stick to the player**: a semi-final participant still carries `"1. místo (A)"`. The UI shows the nick whenever `id` is set, so this does not show.

# Architecture

Stovky × Polárka eCup: public tournament website, player registration and organiser administration.
Two independent competitions (FIFA Cup, NHL Cup) per edition, 24 players each, 4 groups × 6, round robin,
then a main bracket (1st+2nd) and a losers bracket (3rd+4th), quarter-finals → final + 3rd place.

The UI follows the binding prototype; see `docs/design-brief.md` (tokens, every copy text, behaviour).

## Stack
PHP 8.5 · Symfony 8.2 · FrankenPHP worker mode (`ghcr.io/thedevs-cz/php:8.5`) · PostgreSQL 17 · Doctrine ORM 3 ·
Twig · AssetMapper (no Node build) · Stimulus + Turbo · plain CSS with custom properties · Messenger (Doctrine
transport, `worker` container) · Symfony Mailer · Sentry.

## Layers

```
src/
  Tournament/        Pure domain core. No Symfony, no Doctrine. Deterministic algorithms + value objects.
  Entity/            Doctrine entities (persistence model, behaviour-rich, invariants enforced in methods).
  Repository/        Doctrine repositories (incl. row locks).
  Command/<Name>/    Write side: <Name>Command (readonly message) + <Name>Handler (#[AsMessageHandler]).
  Query/             Read side: query services returning readonly view DTOs (src/Query/View/*).
  Event/             Domain events recorded by entities + DomainEventsSubscriber (Doctrine listener that collects them).
  EventHandler/      Event handlers on `event.bus`: e-mails, deleting released logo files.
  Middleware/        DispatchDomainEventsMiddleware (dispatches collected events after commit).
  Controller/        Thin single-action controllers (Public/, Admin/, Security/, Health/, Fragment/).
  Form/              Symfony forms + *FormData DTOs.
  Service/           Infrastructure services (Upload/, Mail/, Identity/, Csv/, Audit/, Text/, Demo/).
  Security/          Login listener (last_login_at).
  Console/           CLI commands (user management, demo/test tools, GDPR).
  Exception/         DomainError hierarchy (each carries the Czech message shown to the user).
  Twig/              Twig extensions/components (team logo/badge, plurals, score formatting).
```

Rules:
- Controllers never touch the EntityManager for writes: they dispatch a Command on `command.bus` and render a
  view DTO from a Query service.
- `command.bus` middleware: `DispatchDomainEventsMiddleware` → `doctrine_transaction` (one transaction per command)
  → `validation`, with `unwrap_exceptions: true`. A failed command rolls back and clears the entity manager, so the
  rest of the request reads the database state. Handlers may return a value (`HandleTrait`), e.g. `RegisterPlayer`
  returns `RegistrationResult` (confirmation text), `AddPartner` the new id, `AnonymizeEdition` the player count.
- **Every write that touches a competition or registration locks the active edition row first**
  (`EditionRepository::lockActiveForWrite()`, or `lockForWrite(slug)` for an explicit edition; `SELECT … FOR UPDATE`). This serialises all writes of an edition:
  registrations (capacity 24, unique team, unique e-mail across both games), draw, results, close/reopen, bracket
  results. Load is tiny (tens of writes per minute at peak) so a single lock is the simplest correct choice.
  DB unique indexes stay as a second line of defence.
- Domain rule violations throw `App\Exception\DomainError` subclasses whose `getMessage()` is the exact Czech text
  from the design brief. Because the bus unwraps exceptions, controllers catch `DomainError` directly and show it.
  Over-long input (command `Assert\Length` limits) fails with Messenger's `ValidationFailedException`.
- Time comes from `Psr\Clock\ClockInterface`; ids are UUID v7 (`Symfony\Component\Uid\Uuid`).
- Personal data (name, e-mail, phone, age) is never rendered on public pages: only nickname, note and team.

## Domain core: `src/Tournament/`
All classes `final readonly` unless stated. 1-based numbers in the public API (group positions 1–6, match numbers
1–15) because that is what users see; the prototype uses 0-based indexes internally.

- `Game` enum: `Fifa = 'fifa'`, `Nhl = 'nhl'`. Methods: `label()` „FIFA Cup (FC)“ / „NHL Cup“, `shortLabel()`
  „FIFA Cup“ / „NHL Cup“, `matchMinutes()` 15 / 20, `stationLabel()` „Stanice FIFA“ / „Stanice NHL“.
- `GroupLetter` enum `A`..`D` (`index()` 0..3, `number()` 1..4).
- `TeamTier` enum (FIFA 5 / 4.5 stars) and `NhlDivision` enum: catalog grouping with section headings.
- `Score` (home ≥ 0, away ≥ 0, int). `TieWinner` enum `Home`, `Away`.
- `GroupSchedule::matches(): list<ScheduledMatch>`. `ScheduledMatch{number 1..15, round 1..5, homePosition, awayPosition}`.
  Fixed pairs (positions): R1 1–6, 2–5, 3–4 · R2 1–5, 6–4, 2–3 · R3 1–4, 5–3, 6–2 · R4 1–3, 4–2, 5–6 · R5 1–2, 3–6, 4–5.
- `StandingsCalculator::calculate(array<int position, ?string playerId> $positions, array<int matchNumber, Score> $results): list<StandingRow>`
  `StandingRow{rank, position, playerId|null, played, won, drawn, lost, goalsFor, goalsAgainst, goalDiff, points}`.
  3/1/0 points; order: points ↓, goal difference ↓, goals for ↓, position ↑ (prototype parity; no head-to-head yet;
  the comparator is isolated in `StandingsOrder` so the club's decision can be added later).
- `GroupDraw::draw(list<DrawEntrant> $entrants, Randomizer $randomizer): array<'A'|'B'|'C'|'D', list<string>>`.
  Exactly 24 entrants (else `DrawRequiresExactly24Players`). Entrants come ordered by registration (created_at, id).
  The first 4 seeded entrants → position 1 of A, B, C, D in order; everyone else (incl. extra seeds) shuffled with
  the injected `Random\Randomizer`, each appended to the group with fewest players (ties → lowest letter).
  Must match `tests/Fixtures/golden/draw-invariants.json`.
- `Bracket\BracketType` enum `Main = 'main'`, `Losers = 'losers'`. `Bracket\BracketKey` enum `q1 q2 q3 q4 s1 s2 f t`
  with `name(BracketType)` („Čtvrtfinále 1“…, „Semifinále 1/2“, „Finále“ / „Finále poražených“, „O 3. místo“).
- `Bracket\BracketResolver::resolve(BracketType $type, ?array $groupRankings, array<string key, BracketResult> $results): BracketView`
  `$groupRankings`: `null` while groups are open, else `array<'A'..'D', list<string playerId>>` ordered 1st..6th
  (the **snapshot taken when groups were closed**, see Competition). Seeding: q1 = A1–B2, q2 = C1–D2, q3 = B1–A2,
  q4 = D1–C2 (losers bracket: ranks 3 and 4); s1 = W(q1)–W(q2), s2 = W(q3)–W(q4), f = W(s1)–W(s2), t = L(s1)–L(s2).
  `BracketResult{home, away, ?TieWinner}`; winner = higher score, or `tieWinner` when equal. A result only counts when
  both participants are known. Placeholder labels: „1. místo (A)“, „2. místo (B)“ (losers „3. místo (A)“ …),
  „Vítěz ČF 1“…„Vítěz ČF 4“, „Vítěz SF 1“, „Vítěz SF 2“, „Poražený SF 1“, „Poražený SF 2“.
  `BracketView{type, matches: array<key, BracketMatchView>, champion: ?string, thirdPlace: ?string}`;
  `BracketMatchView{key, name, home: Participant{?playerId, label}, away, ready, ?result, ?winnerId, ?loserId}`.
- `Bracket\BracketClearing::downstreamOf(BracketKey): list<BracketKey>`: q1,q2 → s1,f,t · q3,q4 → s2,f,t · s1,s2 → f,t.
  Clearing is unconditional on every save/delete (prototype parity).
- Parity: `tests/Unit/Tournament/GoldenParityTest.php` replays every `tests/Fixtures/golden/scenario-*.json`
  (prototype output generated from the original JS) and asserts identical standings, schedule and brackets.

## Persistence model
| Table | Key columns | Notes |
|---|---|---|
| `edition` | id, name, slug, event_date, venue?, entry_fee_czk, registration_open, is_active, registration_counter, payment_account?, payment_note?, created_at | One active edition. History is never rewritten: new editions are new rows. `registration_counter` hands out `player.registration_number` under the edition lock; it never goes back (deleted players and demo reset don't free numbers), so a variable symbol is never reused. `payment_account` is normalised by `BankAccount` (`[prefix-]number/bank` or a grouped CZ IBAN). |
| `competition` | id, edition_id, game, drawn_at?, groups_closed_at?, group_rankings_snapshot json? | UNIQUE(edition, game). Snapshot = final group order stored when groups close (protects brackets from later algorithm changes); cleared on reopen. |
| `team` | id, game, code, name, logo (asset path)?, tier?/division?, position, badge colours, active | Catalog: 24 FIFA + 32 NHL seeded by migration. UNIQUE(game, code). Never hard-deleted (FK RESTRICT); `active=false` hides it. |
| `player` | id, competition_id, edition_id, team_id?, custom_team_name?, custom_team_logo?, nickname, first_name, last_name, email, email_canonical, phone?, age?, note?, status (reserved/paid), seeded, parental_consent, gdpr_consent_at, created_at, paid_at?, payment_confirmation_sent_at?, payment_instructions_sent_at?, anonymized_at? | UNIQUE(competition_id, team_id) WHERE team_id IS NOT NULL; UNIQUE(edition_id, email_canonical). Variable symbol for payment = a per-edition sequential `registration_number`. |
| `group_slot` | id, competition_id, group_letter, position 1–6, player_id | UNIQUE(competition, group, position), UNIQUE(competition, player). Created by draw, deleted by cancel. |
| `match_result` | id, competition_id, stage (group/main/losers), match_key, home_score, away_score, tie_winner?, recorded_by?, recorded_at | UNIQUE(competition, stage, match_key). Group keys `A1`..`D15` (letter + match number). Bracket keys `q1`..`t`. Participants are derived from group slots / snapshot. |
| `partner` | id, edition_id, name, url?, logo?, type (title/partner), position, created_at | Shared by both games. |
| `admin_user` | id, email, password, roles json, created_at, last_login_at? | `ROLE_ADMIN` (správce) ⊃ `ROLE_SCORER` (zapisovatel: results + bracket only). |
| `audit_log` | id, actor (email string), action, subject_type, subject_id?, payload json, created_at | Written for every admin command. Payload never contains personal data beyond ids/nicknames. |
| `sessions` | PdoSessionHandler table | Sessions survive deploys. |
| `messenger_messages` | Doctrine transport | async mail: queue `default` (the `async` transport) and `failed`. |

Both tables are created by the initial migration and excluded from the ORM schema tooling via
`doctrine.dbal.schema_filter`, so `doctrine:schema:validate` and `make:migration` ignore them.
Entity-side enums (`PlayerStatus`, `MatchStage`, `PartnerType`) live in `App\Entity`.

## Write side: commands (`src/Command/<Name>/`)
| Command | Rules (all under the edition lock) |
|---|---|
| `RegisterPlayer` | registration open; spec validation (see brief §2.8, same order + messages); team ∈ game & active; e-mail unique in edition (case-insensitive); competition < 24 players; catalog team free; creates `reserved` player; records `PlayerRegistered` |
| `MarkPlayerPaid` / `CancelPlayerPayment` | toggles status; records `PlayerPaymentConfirmed` while payment_confirmation_sent_at is empty. The e-mail handler sets payment_confirmation_sent_at in the same transaction that queues the mail, so a failed attempt is repeated on the next „Zaplaceno“ |
| `EditPlayer` | nickname (non-empty), note, first/last name, e-mail (unique, same check as registration), phone, age, parental consent (required under 18, as in registration), team (free catalog team of the game or custom name + optional logo), seeded (≤ 4 per competition; not changeable after draw). The team can still change after the draw. An anonymised player keeps no personal data: only nickname, note, team and seeding change, posted personal fields are ignored. |
| `DeletePlayer` | refused when the competition is drawn („Hráč už je rozlosovaný. Nejdřív zruš losování, nebo mu jen změň tým.“) |
| `DrawGroups` / `CancelDraw` | exactly 24 players; draw wipes results, closed state and brackets; cancel wipes slots + all results |
| `RecordGroupResult` / `DeleteGroupResult` | drawn; groups not closed; scores ≥ 0 |
| `CloseGroups` / `ReopenGroups` | close needs all 60 results; stores ranking snapshot; both wipe bracket results. A scorer may close, only an admin may reopen |
| `RecordBracketResult` / `DeleteBracketResult` | groups closed; both participants known; tie needs tie winner; clears downstream keys |
| `AddPartner` / `DeletePartner` | name required; URL without scheme gets `https://` |
| `SetRegistrationOpen` | admin toggle |
| `SetPaymentDetails` | bank account (required; `[prefix-]number/bank code` checked loosely, or a CZ IBAN with a valid mod-97 check) and an optional payment note (≤ 200). Players who already got an account are not mailed again |
| `SendPendingPaymentInstructions` | needs an account; records `PaymentInstructionsRequested` for every reserved, not anonymised player of the edition (both games) with `payment_instructions_sent_at` empty; returns that count. Idempotent: the e-mail handler sets the timestamp |
| `AnonymizeEdition` | GDPR, by edition slug: wipes name, e-mail, phone, age, note and custom team (name and logo file) of all players of the edition, and deletes the `messenger_messages` rows (both queues) whose body contains one of their e-mail addresses. Keeps nickname and catalog team for history; idempotent, returns the number of players anonymised |

Admin commands write `audit_log` (`AuditTrail`: actor = signed-in user's e-mail, `console` from the CLI).
`DrawGroups` takes the competition's players in registration order and the injected `Random\Randomizer`.

Demo/test tools (`App\Service\Demo\DemoTournament`, used by `app:demo:*` and the admin „Testování“ tab) work
under the same edition lock but bypass the command bus: demo players (`…@example.test`) are created and marked paid
without domain events, so they never send e-mail. Every method refuses unless `APP_TEST_TOOLS=1`.

## Read side: query services (`src/Query/`)
- `PublicTournamentQuery`: `overview(Game): PublicOverview` (edition info, teams with state free/reserved/paid,
  free count, 4 group tables, both brackets, registration open), `groupDetail(Game, GroupLetter): GroupDetail`
  (table + 15 matches with names/scores or placeholders „Hráč A3“), `partners(): PartnerList`, `freeTeams(Game)`.
- `AdminDashboardQuery`: stats (registered/24, paid, reserved, played/60 or null), players list (by created_at),
  draw view, results wizard view, bracket view, partners.
- `ExportQuery`: CSV of players and results (UTF-8 BOM, `;` separator for Czech Excel).
Pre-draw display: each group shows its seeded player (seed order → A..D) at position 1 and „Volné místo“ elsewhere.

## Web
Public routes (game in query string `?hra=fifa|nhl`, default fifa; theme class `theme-fifa`/`theme-nhl` on `<body>`):
| Name | Path |
|---|---|
| `homepage` | `/` |
| `group_detail` | `/skupina/{letter}` (a–d) |
| `rules` | `/pravidla` |
| `prizes` | `/o-co-se-hraje` |
| `privacy` | `/ochrana-osobnich-udaju` |
| `parental_consent` | `/souhlas-zakonneho-zastupce` (printable consent template) |
| `registration_submit` | `POST /prihlaska` (PRG back to `homepage` `#prihlaska`, see „Registration endpoint“) |
| `registration_form` | `GET /prihlaska` redirects to `homepage` `#prihlaska` (reload of a refused form) |
| `fragment_teams` / `fragment_groups` / `fragment_bracket` / `fragment_group_detail` | `/_fragment/…` Turbo-frame bodies for the 20 s auto-refresh; `Cache-Control: no-store` |
| `seo_robots` / `seo_sitemap` / `seo_llms_txt` | `/robots.txt`, `/sitemap.xml`, `/llms.txt` (`src/Controller/Seo/`) |

SEO (`src/Controller/Seo/`, `src/Twig/SeoExtension.php`): every indexable page sets `canonical_path` (without `?hra=`),
which drives the canonical link, Open Graph and Twitter tags. Absolute URLs come from `DEFAULT_URI`, never from the
request host. `RobotsHeaderListener` sends `X-Robots-Tag: noindex` for admin, login, logout, registration POST,
fragments, health checks, the consent form and any URL with `potvrzeni`. The homepage carries JSON-LD (WebSite,
both clubs, SportsEvent with the two competitions, FAQPage); subpages carry a BreadcrumbList. FAQ, rules and programme
texts live once in `TournamentFacts` and feed the pages, the JSON-LD and `llms.txt`; date, fee, venue, registration
state and free places come from the edition.

Admin (`/admin`, `?hra=` selects the competition, mobile-first responsive): `admin_players`, `admin_player_edit`,
`admin_draw`, `admin_results`, `admin_bracket`, `admin_partners`, `admin_settings`, `admin_export_players`,
`admin_export_results`, `admin_testing` (only when `APP_TEST_TOOLS=1`, never on production). Login `login`
(`/prihlaseni`), `logout` (`POST /odhlaseni` from the admin header, stateless CSRF token id `logout`). Login
throttling; CSRF on every POST form.

### Registration endpoint (`RegistrationController`)
Anonymous visitors never get a session, so every check works without one. Order of the checks:
1. Rate limiter `registration` (`config/packages/rate_limiter.yaml`): sliding window, 8 submits per 10 minutes per
   client IP (players at the venue share one IP). Over the limit: 429 with `Retry-After`.
2. CSRF: stateless token id `registration` (`csrf_protection.stateless_token_ids`). Symfony accepts a same-origin
   `Origin`/`Sec-Fetch-Site` header, or the double-submit cookie that `csrf_protection_controller.js` sets. Failure: 403.
3. Honeypot `registration[website]` (hidden field). When filled, the response is a fake success and nothing is saved.
4. Signed timer `registration[started_at]` (`RegistrationFormTimer`): `{unix time}.{HMAC-SHA256 with kernel.secret}`,
   rendered by the server. Younger than 3 s, missing or not ours: refused as „too fast“. Older than 12 h: „Formulář
   vypršel, odešli ho prosím znovu.“ with a fresh timer that already counts 3 s, so sending again right away works.
5. `RegisterPlayer` command. A `DomainError` or validation failure re-renders the landing page (422) with the message,
   the typed values and the original timer.

Success is a 303 redirect to `homepage` with the confirmation text in the query parameter `potvrzeni`, signed by
`UriSigner` and valid for 15 minutes, so a changed or old link shows nothing.

## Live data
Public dynamic sections are Turbo frames reloaded by the Stimulus `auto-refresh` controller every 20 s (+ jitter),
paused while the tab is hidden; UI state (selected bracket, slider position, open menu) lives outside the frames or is
restored after reload. Requirement: ≤ 30 s.

## E-mails (async)
`PlayerRegistered` → player confirmation with payment instructions (amount, VS = registration number, account from
`edition.payment_account` or „Platební údaje ti pošleme v dalším e-mailu.“) + admin notification
(`ADMIN_NOTIFICATION_EMAIL`); two independent handlers, so one failing never blocks the other. First
`PlayerPaymentConfirmed` → payment confirmation. `PaymentInstructionsRequested` → the follow-up payment e-mail
(`payment_instructions`). The registration confirmation and the follow-up set `player.payment_instructions_sent_at`
when they are queued with an account, under a player row lock, in the same transaction as the queued mail; a mail that
cannot be queued leaves the player pending. Both carry the payment note and, when the account parses, a „QR Platba“
image (SPAYD payload from `Service\Payment\Spayd`, PNG by `endroid/qr-code`) as an inline `cid:` attachment; a
failing QR generator only drops the image. Templates in `templates/emails/` (drafts until the club supplies
texts). From `MAILER_FROM_NAME <MAILER_FROM_EMAIL>`, Reply-To `ADMIN_NOTIFICATION_EMAIL`; the admin notification
has Reply-To = the player. Events are dispatched after commit; a failing event handler is logged and never rolls
back the command. Mails are queued as `SendEmailMessage` on the `async` transport.

## Uploads
Logos (partners, custom teams): ≤ 2 MB, content-sniffed PNG/JPEG/WebP/SVG; raster at most 4000 px per side
(checked before GD decodes it), re-encoded (max 480 px) with GD; SVG sanitised (`enshrined/svg-sanitize`); random
file names under `public/uploads/` (persistent volume, backed up; parameter `app.upload_dir`, `var/test-uploads` in
tests). Replaced/removed logos are deleted after commit via the `LogoReleased` event. A logo stored by a command that
then fails is deleted by `DispatchDomainEventsMiddleware` (the uploader remembers what it stored during the command).

Caddy serves the files directly. `.docker/Caddyfile` (copied over the base image's `/etc/caddy/Caddyfile`) adds
`X-Content-Type-Options: nosniff` to every response and a sandboxing `Content-Security-Policy` to `/uploads/*`, so an
SVG opened directly cannot run scripts. HSTS, `X-Frame-Options` and `Referrer-Policy` come from Traefik.

## Configuration (env)
`APP_URL`, `DEFAULT_URI`, `DATABASE_URL`, `MAILER_DSN`, `MAILER_FROM_EMAIL`, `MAILER_FROM_NAME`,
`ADMIN_NOTIFICATION_EMAIL`, `APP_TEST_TOOLS` (0 on production), `TRUSTED_PROXIES`, `TRUSTED_HOSTS`, `SENTRY_DSN`,
`MESSENGER_TRANSPORT_DSN`. Production values: lily.srv `apps/hrajemezafm/compose.yaml` (static) + Infisical (secrets).

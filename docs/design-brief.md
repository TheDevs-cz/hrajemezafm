# Stovky × Polárka eCup — implementation brief (extracted from the design prototype)

Source: the club's binding prototype (Claude design artifact, not in this repo).
Assets from the prototype live in `assets/images/` (team logos `teams/<game>-<CODE>.png`, hero photos) and `assets/icons/`.
Algorithm parity with the prototype is proven by `tests/Fixtures/golden/` (generated from the prototype's JS).

---

## 0. Prototype anatomy (what is scaffolding, what is real)

| File | Canvas title | Purpose |
|---|---|---|
| Main.dc.html | Landing page (1440×6780) | Public one-page site: hero, how-to, clubs/teams, group tables, bracket, programme, registration form, partners, footer |
| Skupina.dc.html | Komponenta: rozlosování skupiny | Group detail page (table + 15-match schedule). Prop `startGroup` A–D |
| SkupinaA…D.dc.html | Skupina X – rozlosování | Thin wrappers: `<dc-import name="Skupina" start-group="X">`; `<title>Skupina X – rozlosování</title>` |
| Pravidla.dc.html | Pravidla | Rules page (11 rules, FIFA/NHL variant texts) |
| Ceny.dc.html | O co se hraje | Prizes page (placeholders) |
| Admin.dc.html | Administrace | Organiser admin with 6 tabs |

HTML `<title>`s: Main „Stovky × Polárka eCup“, Skupina „Rozlosování skupiny“, wrappers „Skupina A – rozlosování“ (B/C/D), Pravidla „Pravidla turnaje“, Ceny „O co se hraje“, Admin „Administrace turnaje“. `<html lang="cs">`.

- Data lives in one localStorage JSON (`ecupData1`), seeded on first load (§9). In the real app this is the DB.
- Pages react to other tabs via the `storage` event (`ES.watch`) — admin changes appear live on the web. Not needed server-side (a plain reload is fine), but "Na webu se už ukazují" implies immediate visibility.
- **Prototype-only scaffolding, do NOT build:** `ecupLS` / `mobile` state, `frameOuter`/`frameInner` (390px phone frame, bg `#2a2d33`, radius 28px, shadow `0 20px 60px rgba(0,0,0,.5)`), the „← Zpět na desktop“ pill button, `mobileLabel` („Zpět na desktop“ / „Zobrazit na mobilu“ — dead code), `.dtog` class (dead), `btnF`/`btnN` in Main (computed, unused), `opts.sel` (unused), `noLogo`/`noTitle` flags on partners (partially unused), `hint-placeholder-*` attributes.
- The game switch (FIFA/NHL) is **component state**, not URL. Every page starts on FIFA. In the real app put it in the URL (e.g. `?hra=nhl` or `/nhl/...`) — see §10.

---

## 1. Design tokens

### 1.1 Font
Montserrat (Google Fonts) weights 400, 500, 600, 700, 800, 900: `https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap`, fallback `sans-serif`. Everything is Montserrat. Body `margin:0`; `html{scroll-behavior:smooth}` (Main).

### 1.2 Theme mechanism (FIFA blue / NHL red)
All colours come from CSS custom properties set inline on the page root wrapper; switching game swaps the whole set (root has `transition: color .4s` on Main, `transition: background-color .4s` on subpages). Implement as e.g. `<body class="theme-fifa">` / `.theme-nhl` with these vars:

| var | FIFA | NHL | used for |
|---|---|---|---|
| `--hi` | `#29b2ec` | `#ef5245` | highlight: links, CTA bg, labels, numbers, active underline, progress |
| `--on` | `#031c45` | `#111111` | text colour on `--hi` buttons |
| `--bg` | `#061430` | `#0e0e0e` | page background |
| `--dark` | `#030c1f` | `#000000` | hero/header/partners/footer background, mobile menu |
| `--mu` | `#a3b6cf` | `#b3b3b3` | muted text |
| `--ink` | `#ffffff` | `#ffffff` | main text (Main only) |
| `--ac` | `#035990` | `#bb261a` | defined in Main, not referenced |
| `--red` | `#bb261a` | `#bb261a` | NHL division headings (same in both themes) |
| `--surf` | `#0d2148` | `#1b1b1b` | defined in Main, not referenced |
| `--soft` | `rgba(255,255,255,.08)` | same | input bg, round-nav buttons |

Pravidla/Ceny/Admin set only `--hi --on --bg --dark --mu`; Skupina only `--hi --bg --dark --mu`.
Hard-coded per-game values (not vars): primary submit button bg FIFA `#035990` / NHL `#bb261a` (`ctaBg`); group-table heading „Skupina X“ colour `accent` = `#29b2ec`/`#ef5245`; bracket "Finále" label = same; band background gradient, band title colour (FIFA `#6fd0ff`, NHL `#ffd2cc`).

### 1.3 Fixed colours
- Success: `#3ecf7a` (paid, success flash border, ✓ texts); success box bg `rgba(62,207,122,.1)`, border-left 4px.
- Warning / reservation: `#f5b942` (clock badge, „Rezervace“, minors' age, seed ★, champion line, error flash border); error box bg `rgba(245,185,66,.1)`, border-left 3px `#f5b942`, text `#ffd98a`.
- Danger button: bg `rgba(239,82,69,.16)`, text `#ff9a90`; danger confirm text `#ff9a90`.
- Hero: circle buttons bg `#0c1420`; NHL circle sub-label `#ff8a7d`; photo-placeholder text `#e6eef6`; footer text `#b9c4d3`.
- Lines: header divider `rgba(255,255,255,.22)`; table/list rows `rgba(255,255,255,.1)` (also `.08`, `.14`); mobile-menu item lines `rgba(255,255,255,.08)`; footer nav dashed `rgba(255,255,255,.18)`; bracket connector `rgba(255,255,255,.3)`; empty-slot dashed circle `rgba(255,255,255,.45)`; timeline line `rgba(255,255,255,.85)`.
- Ghost/secondary bg: `rgba(255,255,255,.08)` (hover `.14`), cards `rgba(255,255,255,.04)`/`.05` (hover `.1`), disabled bg `rgba(255,255,255,.05)` text `rgba(255,255,255,.35)`.
- Big background numerals / watermark: `rgba(255,255,255,.07)` / `.08`.
- Ceny „VS“ numeral: `#ef5245` in both themes.

### 1.4 Gradients
- Hero blue panel: `linear-gradient(115deg, #031c45 0%, #035990 45%, #0099d5 100%)`
- Hero red panel: `linear-gradient(245deg, #e0473a 0%, #bb261a 45%, #1a1a1a 100%)`
- Band FIFA: `linear-gradient(100deg, #031c45 0%, #035990 55%, #0099d5 100%)`
- Band NHL: `linear-gradient(100deg, #0d0d0d 0%, #3a0b07 45%, #bb261a 100%)`
- Photo placeholder: `linear-gradient(180deg, rgba(255,255,255,.12), rgba(255,255,255,0))`, `border-radius: 50% 50% 0 0`
- Logo-less team shield badge: `linear-gradient(<bg> 82%, <ac> 82%)` (hard stop = coloured bottom stripe), see 1.9.

### 1.5 Typography scale (all Montserrat)
- Hero „E-CUP“: 900, `clamp(90px,15cqw,230px)`, line-height 1, letter-spacing -0.04em, white, centered.
- Wordmark (header): 900 20px, letter-spacing .04em — „Stovky <span --hi>×</span> Polárka <span --hi>eCup</span>“. Subpage wordmark 800 19px (hidden ≤640px).
- Subpage H1 (Pravidla/Ceny/Skupina): 900 `clamp(56px,8cqw,112px)`, line-height .9, letter-spacing -0.04em; subtitle 600 18px `--hi`, margin-top 14px.
- Section H2 (Main): 800 `clamp(34px,4cqw,48px)`, margin 0 0 12px; section lead 16px `--mu`, margin-bottom 56px (64px for Program). Partners H2 800 `clamp(28px,3cqw,36px)`.
- Band H2: 800 `clamp(40px,5cqw,60px)`, line-height 1.05; band sub 700 20px `rgba(255,255,255,.85)`; band label above 700 18px letter-spacing .04em.
- Card H3: 800 22px; card body 15px/1.6 `--mu`; big step number 900 56px letter-spacing -0.04em `--hi`; watermark number 900 150px.
- Nav links: 700 12px, letter-spacing .06em, uppercase, no underline; hover colour `--hi`. Mobile menu items 700 16px.
- Small caps labels: 700 12px letter-spacing .1em–.12em uppercase `--hi` (round names, „Titulární partner“, tier/division names 14px .12em).
- Table: 14px body; th 500 12px letter-spacing .08em `--mu` centered. Skupina page table 16px, th 600 12px.
- Form label `.lb`: 700 12px uppercase .06em, gap 8px; inputs 500 15px.
- Buttons: CTA 800 16px letter-spacing .04em; submit 800 16px .06em; toggles 800 14–16px; `.tg` 800 15px uppercase .06em.
- Admin: H1 800 30px; stat value 900 40px letter-spacing -0.03em; stat label 700 12px uppercase .08em `--mu`; tab 800 15px; `.lb` 700 11px uppercase .08em `--mu`; score inputs 800 32px.
- Classes: `.o` = 700 + letter-spacing -0.01em; `.u` = uppercase + letter-spacing .08em.

### 1.6 Layout & spacing
- Container: `max-width: 1200px; margin: 0 auto; padding-inline: clamp(20px,4cqw,40px)`.
- Main sections: `#hry` padding 90px top/bottom; `#kluby` margin-top 40px; band padding 110px 0 120px (mobile 70px 0 80px); `#seznam` 60px top 20px bottom; `#skupiny` 90/40; `#pavouk` 90/20; `#program` 90/60; `#prihlaska` 90/100; `#partneri` 72/40; footer 10px top 36px bottom.
- Grids: step cards `repeat(auto-fit,minmax(300px,1fr))` gap 40; club list `repeat(auto-fill,minmax(230px,1fr))` gap 18px 24px; NHL divisions `repeat(auto-fit,minmax(240px,1fr))` gap 32; group tables `repeat(auto-fit,minmax(min(100%,460px),1fr))` gap 56px 72px; form `repeat(auto-fit,minmax(240px,1fr))` gap 22px 24px; rules `repeat(auto-fit,minmax(min(100%,340px),1fr))` gap 44px 64px; prizes `repeat(auto-fit,minmax(220px,1fr))` gap 48px 56px.
- Touch targets ≥44px everywhere (min-height 44/48/50/56).

### 1.7 Radii, borders, shadows
Radius 4px on buttons/inputs/CTAs; 50% circles; 999px pill (prototype only); 3px progress bar / dots; band photo placeholder `50% 50% 0 0`. Submit button „Odeslat přihlášku“ has **no** radius (square). Step cards: `2px dotted var(--hi)`, no radius. Only shadows: mobile frame (scaffolding) and badge `inset 0 0 0 1px rgba(255,255,255,.15)`.

### 1.8 Breakpoint
A single breakpoint: **`@container (max-width: 640px)`** on the page root (`container-type: inline-size`), with `cqw` units in clamps. In a normal site translate to `@media (max-width: 640px)` and `cqw` → `vw` (root is full-width). Admin has no responsive rules (desktop only).
Main ≤640px overrides: hide desktop nav, show hamburger + mobile menu; hero circles 110×110 (first span 20px) at `.hs-f{left:20px;top:360px}`, `.hs-h{right:20px;top:800px}`; `#top{min-height:1180px}`; `.ecup{top:110px}`; hero clip-paths change (1.10); hero photos `height:400px` at `left:64%;bottom:38.5%` (blue) and `left:36%;bottom:4%` (red); band clip `polygon(0 3%,100% 0,100% 97%,0 100%)` and watermark hidden; bracket becomes a slider (§2.6); group tables 13px, td padding 8px 3px, th 10px padding 0 3px 8px, logos 20px, club sub-line 11px; `.fx img` (featured logos) forced 52×52 (all widths).
Skupina ≤640px: table 13px, td 10px 4px, th 0 4px 10px; match rows grid `58px minmax(0,1fr) 38px minmax(0,1fr)` gap 8px, spans 13px, first span 11px; wordmark hidden.
Pravidla/Ceny ≤640px: wordmark hidden.

### 1.9 Logo-less shield badge (team fallback)
Used only when a team has no logo (in the catalog only **SEA – Seattle Kraken**) and for admin "custom" teams without uploaded logo. Text = team code.
- Large (club list, Main `B().badge`): 40×46px, padding-bottom 6px, 800 11px letter-spacing .01em, bg `linear-gradient(bg 82%, ac 82%)`, colour fg, `clip-path: polygon(0 0,100% 0,100% 74%,50% 100%,0 74%)`, `box-shadow: inset 0 0 0 1px rgba(255,255,255,.15)`.
- Mini (`ES.badge(t,w=22)`): w×round(w×1.18) (22×26), padding-bottom 4px, 800 7px, same gradient/clip; defaults bg `#333`, ac `#888`, fg `#fff`. Custom team: bg `#2b3550`, fg `#fff`, ac `#8a96b5`; code = first 3 letters of the custom name (`/[^A-Za-zÀ-ž]/g` stripped), uppercased.

### 1.10 Hero skew / clip-paths (Main `#top`)
Layers (bottom→top): blue panel `.pl-b` (clip `polygon(0 34%, 22% 44%, 52% 52%, 52% 100%, 0 92%)`), red panel `.pl-r` (`polygon(48% 52%, 70% 40%, 100% 28%, 100% 84%, 82% 88%, 48% 100%)`); header z10; „E-CUP“ z1 at top 150px; photo clip `.cl-b` z1 (`polygon(0 0, 52% 0, 52% 100%, 0 92%)`, img left 27% bottom 0 translateX(-50%) height `min(470px,58cqw)`); photo clip `.cl-r` z1 (`polygon(48% 0, 100% 0, 100% 84%, 82% 88%, 48% 100%)`, img left 74% bottom 7% height `min(430px,54cqw)`) — photos come after „E-CUP“ in DOM so they overlap the big text; jagged "mountain" divider z2 at bottom (height 90px, bg `var(--bg)`, `clip-path: polygon(0 100%, 0 60%, 50% 25%, 60% 70%, 85% 10%, 100% 45%, 100% 100%)`, bottom -1px); circle CTAs z3.
Mobile: `.pl-b`/`.cl-b` `polygon(0 24%,100% 19%,100% 57%,0 62%)`; `.pl-r`/`.cl-r` `polygon(0 62%,100% 57%,100% 95%,0 100%)` (two stacked skewed bands).
Band `#kluby` desktop clip: `polygon(0 12%, 9% 22%, 27% 0, 100% 3%, 100% 88%, 62% 92%, 0 100%)`.
Hero section: `background: var(--dark)`, colour white, `min-height: 760px`, overflow hidden.

### 1.11 Animations
- Hero circles `.hs`: `transition: transform .25s`, hover `scale(1.08)`.
- Theme switch: colour .4s (Main) / background-color .4s (subpages).
- Mobile bracket slide: `transform: translateX(calc(var(--ri) * -100%)); transition: transform .35s ease`.
- Round dots: `transition: width .3s` (active 22px, inactive 6px).
- `scroll-behavior: smooth` for anchor links. No keyframe animations.
- Focus: inputs `outline: none` but `:focus-visible { outline: 2px solid var(--hi); outline-offset: 2px }`.

### 1.12 Button recipes
- **CTA link** (`Registrovat`, `Rozlosování skupiny X →`): bg `--hi`, colour `--on`, radius 4, 800; big: min-height 56, padding 0 40, 16px, letter-spacing .04em; small: min-height 44, padding 0 22, 14px, margin-top 20.
- **Toggle pair** (subpages FIFA/NHL, Main bracket, Admin): on = bg `--hi`-equivalent hard-coded (`#29b2ec`/`#ef5245`) + colour `#031c45`/`#111111`; off = bg `rgba(255,255,255,.08)` + white. Sizes: subpages min-height 44 padding 0 22 800 16px; Main bracket 44 / 0 18 / 800 14px; Admin game toggle 44 / 0 20 / 800 14px; group letter tabs (Skupina, Admin wizard) min-width 48 min-height 44 padding 0 14 800 16px.
- **Band toggle `.tg`** (FIFA / NHL in clubs band): transparent, white, 800 15px uppercase, min-height 44, padding 0 12; active opacity 1 + `border-bottom: 3px solid #fff`; inactive opacity .6, transparent border.
- **Admin**: `.bt` primary (bg `--hi`, colour `--on`, min-h 44, padding 0 18, 800 14px); `.bg` ghost (rgba .08, hover .14, white, min-h 40, padding 0 14, 700 13px); `.bd` danger (rgba(239,82,69,.16), `#ff9a90`, 40/0 14/700 13px); `.bx` disabled lookalike (span, rgba .05 bg, rgba .35 text, 44/0 18/800 14px).

---

## 2. Landing page (Main) — section by section

Sticky nothing; one long page. Anchors: `#top #hry #kluby #seznam #skupiny #pavouk #program #prihlaska #partneri`.

### 2.1 Header (inside hero, z10)
- Wordmark link → `#top`: „Stovky × Polárka eCup“ (× and eCup in `--hi`).
- Desktop nav `.nv` (gap 32px): „Hry“ (#hry, permanently coloured `--hi`), „Kluby a týmy“ (#kluby), „Skupiny“ (#skupiny), „Pavouk“ (#pavouk), „Program“ (#program), „O co se hraje“ (→ prizes page), „Pravidla“ (→ rules page), „Přihláška“ (#prihlaska), lock icon link → admin (`aria-label`/`title` „Administrace“, opacity .75).
- Bottom border 1px `rgba(255,255,255,.22)`, padding 22px top / 18px bottom.
- ≤640px: hamburger button (44×44, `aria-label="Menu"`, `aria-expanded`), icon swaps menu ↔ close. Open → dropdown `nav.mnav` (`aria-label="Mobilní menu"`), absolute below header, bg `--dark`: items „Hry“, „Kluby a týmy“, „Skupiny“, „Pavouk“, „Program“, „O co se hraje“, „Pravidla“, lock + „Administrace“, then full-width button „Přihláška“ (bg `--hi`, colour `--on`, min-h 46, 800 15px, margin-top 18). Anchor items close the menu on click (page links don't need to).

### 2.2 Hero `#top`
- Giant „E-CUP“ (decorative, aria-hidden).
- Two photos: left/blue `hero-fifa.webp` (man in blue hoodie), right/red `hero-nhl.webp` (man in red hoodie + headset). Both `alt=""`.
- Two 140px round CTAs (link to `#prihlaska`) that also **set the game**:
  - left: „Fotbal“ (900 24px) / „Hraju FC +“ (12px uppercase, `--hi`) → game = FIFA
  - right: „Hokej“ / „Hraju NHL +“ (colour `#ff8a7d`) → game = NHL
  That's the "form prefill": the game is shared page state, so the registration form's game select shows the chosen game. Server-side: link to `?hra=fifa#prihlaska` / `?hra=nhl#prihlaska`.

### 2.3 „Jak se zapojit“ `#hry`
- H2 „Jak se zapojit“; lead „Zimní edice · sobota 16. 1. 2027 · tři kroky a hraješ“.
- 3 dotted cards (big number + faint watermark number 01/02/03):
  1. „01“ — „Vyplň registrační formulář“ — „Jméno, kontakt a přezdívku na PSN. Hráči do 18 let se souhlasem rodiče.“
  2. „02“ — „Vyber si hru“ — „FIFA Cup (FC), nebo NHL Cup. Obě soutěže běží současně, každý hraje jednu.“
  3. „03“ — „Vyber si tým“ — „Kluby 4–5★ ve FIFA, všech 32 týmů v NHL. Každý tým může mít jen jeden hráč, tak neváhej.“
- CTA „Registrovat ↓“ → `#prihlaska` (margin-top 56).

### 2.4 Clubs/teams band `#kluby` + list `#seznam`
- Label above band (700 18px): FIFA „Kluby FIFA Cupu“ / NHL „Týmy NHL Cupu“.
- Skewed gradient band (1.4/1.10), watermark „Hraj za své“ (left 28%, top 120px, 900 `clamp(70px,9cqw,130px)`, rgba .08; hidden mobile).
- Left column (flex 1 1 420px):
  - toggle group (`role=group aria-label="Výběr hry"`): „FIFA“ / „NHL“ (`aria-pressed`). Switches the whole page's game.
  - H2: FIFA „Vyber si svůj klub“ / NHL „Vyber si svůj tým“ (colour `#6fd0ff` / `#ffd2cc`).
  - Sub: „Zbývá {N} klubů“ / „Zbývá {N} týmů“, N = teams of the game neither reserved nor paid.
  - 6 featured logos (44px img in 52px box; CSS forces 52px): FIFA = PSG, RMA, MCI, FCB, BAR, ARS; NHL = BOS, PIT, COL, EDM, TOR, VGK. No taken-state styling here.
  - Underlined link (width 290, border-bottom 2px `--hi`, 13px uppercase) → `#seznam`: „Všech 24 klubů →“ / „Všech 32 týmů →“.
- Right column: photo placeholder (min-height 360, arch shape): „[FOTO: dynamický výřez hráče<br>v dresu Valcířů nebo Rysů, PNG]“ — real cut-out photo to be supplied.
- `#seznam` legend (13px `--mu`): white dot „volné“; clock icon (colour `#f5b942`) „rezervace, čeká na zaplacení“; dot at opacity .2 „obsazeno, zaplaceno“.
- FIFA: two tiers, heading 14px uppercase .12em `--hi`:
  - „★★★★★  5 hvězdiček“ (two spaces) — PSG Paris Saint-Germain, RMA Real Madrid, MCI Manchester City, FCB Bayern Mnichov, BAR FC Barcelona, ARS Arsenal, LIV Liverpool, ATM Atlético Madrid.
  - „★★★★½  4,5 hvězdičky“ — JUV Juventus, MUN Manchester United, CHE Chelsea, NAP SSC Neapol, BVB Borussia Dortmund, ROM AS Řím, TOT Tottenham Hotspur, AVL Aston Villa, INT Inter Milán, B04 Bayer Leverkusen, NEW Newcastle United, GAL Galatasaray, BEN SL Benfica, POR FC Porto, ACM AC Milán, ATA Atalanta.
  - Footnote (13px `--mu`): „24 nejlépe hodnocených klubů ve FC 27. Některé kluby jsou ve hře pod jiným názvem, třeba Inter jako Lombardia FC. Chceš hrát za jiný klub, třeba za Slavii? V přihlášce vyber „Jiný tým“.“
- NHL: four division columns, heading colour `--red` (#bb261a):
  - „ATLANTIC“: BOS Boston Bruins, BUF Buffalo Sabres, DET Detroit Red Wings, FLA Florida Panthers, MTL Montreal Canadiens, OTT Ottawa Senators, TBL Tampa Bay Lightning, TOR Toronto Maple Leafs
  - „METROPOLITAN“: CAR Carolina Hurricanes, CBJ Columbus Blue Jackets, NJD New Jersey Devils, NYI New York Islanders, NYR New York Rangers, PHI Philadelphia Flyers, PIT Pittsburgh Penguins, WSH Washington Capitals
  - „CENTRAL“: CHI Chicago Blackhawks, COL Colorado Avalanche, DAL Dallas Stars, MIN Minnesota Wild, NSH Nashville Predators, STL St. Louis Blues, UTA Utah Mammoth, WPG Winnipeg Jets
  - „PACIFIC“: ANA Anaheim Ducks, CGY Calgary Flames, EDM Edmonton Oilers, LAK Los Angeles Kings, SJS San Jose Sharks, SEA Seattle Kraken (no logo → badge), VAN Vancouver Canucks, VGK Vegas Golden Knights
- Item: logo 44px (or large badge) + name (400 14px). **States:** free = opacity 1; reserved = opacity **0.2** + yellow badge after it: clock icon + „rezervace“ (11px 700 uppercase .06em `#f5b942`, `title="Rezervace, čeká na zaplacení"`); paid = opacity **0.2**, no badge. Only the logo+name span is dimmed, the badge stays full colour. Custom („Jiný tým“) players never block a catalog team.

### 2.5 Group tables `#skupiny`
- H2 „Tabulky skupin“; lead „{FIFA Cup (FC) | NHL Cup} · první dva do hlavního pavouka, třetí a čtvrtý do pavouka poražených“.
- 4 tables (A–D), heading „Skupina A“ (600 28px, colour accent).
- Columns: „Hráč“ (left), „Z“ (zápasy), „V“ (výhry), „R“ (remízy), „P“ (prohry), „Skóre“ (gf:ga), „B“ (body, bold).
- Row: logo 24px (or mini badge, or dashed empty circle) + two-line name: nick (fallback „Hráč“) and sub-line (12px `--mu`) = player's `note` (e.g. „A-tým Valcířů“) or team name. Row text white.
- Empty slot (before draw): name „Volné místo“, colour muted (`#a3b6cf`/`#b3b3b3`), dashed circle, all zeros „0“ and „0:0“. Before the draw, each group shows only its seeded player in row 1 (seed order → A,B,C,D) + 5× „Volné místo“.
- Rows sorted by standings (§8.3). Under each table: CTA „Rozlosování skupiny {X} →“ → group page X.

### 2.6 Bracket `#pavouk`
- H2 „Pavouk“; lead (max-width 620, 16px/1.6 `--mu`):
  - main: „Pro 8 hráčů, první dva z každé skupiny. Hraje se na jeden zápas, při remíze prodloužení a penalty nebo nájezdy.“
  - losers: „Pro 8 hráčů ze 3. a 4. místa ve skupinách. I po skupině se hraje dál, vítěz pavouka poražených získá merch a vstupenky.“
- Toggle (`role=group aria-label="Pavouk"`): „Hlavní pavouk“ / „Pavouk poražených“.
- Desktop: 3 columns (min-width 900px, min-height 520, gap 56, horizontal scroll if narrower): round labels „Čtvrtfinále“, „Semifinále“, „Finále“ (700 12px .12em uppercase `--hi`).
  - Čtvrtfinále: two pair-blocks [q1,q2] and [q3,q4], each with a right bracket connector (`right:-28px; top/bottom 25%; width 20px; border 1px rgba(255,255,255,.3); no left border`).
  - Semifinále: one block [s1,s2] with connector.
  - Finále column: label „Finále“ (main, colour `#29b2ec`/`#ef5245`) or „Finále poražených“ (losers, white), then the final match; then label „O 3. místo“ (colour `--mu`) and the 3rd-place match (gap 40px).
  - Each match = two lines (padding 9px 0, first has bottom border rgba .14): dashed 20px circle, name (nick or placeholder label), score (700 `--mu`).
  - Placeholder labels: QF sides „1. místo (A)“, „2. místo (B)“… (losers: „3. místo (A)“, „4. místo (B)“…); later rounds „Vítěz ČF 1“…„Vítěz ČF 4“, „Vítěz SF 1“, „Vítěz SF 2“, 3rd place „Poražený SF 1“, „Poražený SF 2“. Names appear only after admin closes the groups.
  - Score: „–“ if no result; otherwise the number, plus „ P“ appended to the side that won a drawn game on OT/penalties (e.g. „2 P“ vs „2“).
  - No team logos, no winner highlighting on the public bracket.
- ≤640px slider: nav row `.bnav` (flex, space-between): round "←" button (`aria-label="Předchozí kolo"`, 44px circle bg `--soft`, opacity .35 at first round), centre: round name („Čtvrtfinále“/„Semifinále“/„Finále“, 800 16px) + 3 dots (active 22×6 `--hi`, inactive 6×6 rgba .3), "→" button (`aria-label="Další kolo"`, opacity .35 at last). Columns become 100%-wide slides; connectors and round labels hidden. Swipe: touchstart/touchend, |dx| ≥ 40px → next (dx<0) / prev. Index clamps 0..2.

### 2.7 Programme `#program`
- H2 „Program dne“; lead (3 lines with `<br>`): „sobota 16. 1. 2027 · Místo turnaje bude upřesněno podle projeveného zájmu.“ / „Při velkém zájmu hrajeme dva dny: v sobotu skupiny, v neděli play-off, exhibice a finále.“ / „Časy jsou pouze orientační a můžou se posunout podle průběhu jednotlivých zápasů.“
- Horizontal timeline (`<ol>`, 7 equal columns, min-width 1000px → horizontal scroll on mobile; full-bleed 1px line at top 19px). Marker: 9px white dot; item 4 (exhibice) is a ring: 38px circle 1.5px white border, bg `--bg`, 16px white dot inside. Each item: time (700 14px `--hi`), title (400 16px), note (13px/1.5 `--mu`):
  1. 9:00 — registrace — prezence a focení hráčů
  2. 9:30 — zahájení — představení skupin
  3. 9:45 — skupiny — 6 hráčů, každý s každým
  4. 14:45 — exhibice — Valcíři vs Rysi na plátně
  5. 15:15 — play-off — hlavní pavouk i pavouk poražených
  6. 17:00 — finále — FIFA i NHL na plátně
  7. 17:45 — vyhlášení — ceny a společné foto

### 2.8 Registration form `#prihlaska`
- H2 „Přihláška“; lead: „24 míst v každé soutěži · startovné 350 Kč včetně vstupenky · do 18 let se souhlasem rodiče · <a>pravidla turnaje</a>“ (link → rules page, `--hi`, 700).
- Fields (inputs `.fi`: min-height 50, padding 12px 14px, radius 4, bg `--soft`, white 500 15px, no border):
  1. „Hra“ (full width) select: „FIFA Cup (FC)“ (fifa) / „NHL Cup“ (nhl). Custom chevron icon at right 18px. Changing it switches the page theme and clears team + other.
  2. „Jméno“ (text, autocomplete given-name) · „Příjmení“ (family-name)
  3. „E-mail“ (email) · „Telefon“ (tel)
  4. „Věk“ (number, min 6) · „Přezdívka (PSN)“ (text)
  5. „Chci hrát za“ (full width) select: first option „Vyber tým“ (value ''), then all **free** teams of the current game (neither reserved nor paid) as name (value = code), last „Jiný tým (napiš ho níže)“ (value `__jiny`).
  6. If `__jiny`: „Za jaký tým chceš hrát“ text input, placeholder FIFA „třeba SK Slavia Praha“ / NHL „třeba tým z jiné ligy, který je ve hře“.
  7. Row: checkbox (22px, accent `--hi`) „Je mi méně než 18 let a mám souhlas rodiče“ + link with download icon „Stáhnout vzor souhlasu (PDF)“ (href `#` – PDF to be supplied; underline offset 4px, `--hi`).
  8. Checkbox „Souhlasím se zpracováním osobních údajů a s focením na akci“.
  9. Error box (role=alert) when error.
  10. Submit „Odeslat přihlášku“ (bg `#035990`/`#bb261a`, white, 800 16px .06em, min-height 50, padding 0 40, square).
- Validation (in this order, first failure shown; any field edit clears the error):
  1. first or last empty → „Vyplň jméno a příjmení.“
  2. email not `^[^@\s]+@[^@\s]+\.[^@\s]+$` → „Zkontroluj e-mail.“
  3. nick empty → „Vyplň přezdívku (PSN).“
  4. no team → „Vyber tým, za který chceš hrát.“
  5. `__jiny` and empty other → „Napiš, za jaký tým chceš hrát.“
  6. age parses and < 18 and u18 unchecked → „Hráči do 18 let potřebují souhlas rodiče, zaškrtni ho prosím.“
  7. gdpr unchecked → „Potvrď souhlas se zpracováním osobních údajů.“
  8. e-mail already registered (any game, case-insensitive) → „Tento e-mail už je přihlášený. Hrát se dá jen jedna hra.“
  9. game already has ≥24 players (reserved + paid) → „Tahle soutěž je už plná.“
  10. catalog team already taken in that game → „Tenhle tým si mezitím někdo zarezervoval, vyber prosím jiný.“
  11. save failure → „Přihlášku se nepodařilo uložit, zkus to prosím znovu.“
  (Phone and age are optional; all strings trimmed.)
- On success: player created with `status: 'reserved'`, `custom: {name, logo:''}` for „Jiný tým“; form reset; success box (role=status, border-left 4px `#3ecf7a`, bg rgba(62,207,122,.1)): title „Přihláška odeslána“ (800 20px), text „Díky, {nick}! Tým {teamName} máš v rezervaci. Oficiálně tě zapíšeme po zaplacení startovného 350 Kč.“, button „Zavřít“. The team immediately shows as reserved in the list and disappears from the select.

### 2.9 Partners `#partneri` (bg `--dark`)
- H2 „Partneři turnaje“ (white).
- Row: „Titulární partner“ (label) → if a title partner exists: link (target _blank, rel noopener) with logo (max 240×72, contain, left) + name (700 15px); else placeholder „[LOGO TITULÁRNÍHO PARTNERA]“ (min-height 96, `--mu`). Next to it „Pořádají“: „Fotbal FM“ „×“ (in `--hi`) „HC Frýdek-Místek“ (800 20px).
- „Partneři“ label → list of partner links (flex 0 1 180px; logo max 170×56; name 600 13px `--mu`) or 6× placeholder „[LOGO PARTNERA]“ when none.
- Partner URL fallback `#` when empty. Only the first `type:'title'` partner is shown as title.

### 2.10 Footer (bg `--dark`, text `#b9c4d3`)
- Nav (same as header minus admin): „Hry“ (`--hi`), „Kluby a týmy“, „Skupiny“, „Pavouk“, „Program“, „O co se hraje“, „Pravidla“, „Přihláška“; dashed bottom border.
- Bottom row (12px uppercase .06em): „Fotbal FM × HC Frýdek-Místek“ (white 600) · „Ochrana osobních údajů · 2027“ (not linked in prototype — should link to privacy page).

---

## 3. Group page (Skupina, one per A–D)

- Header (bg `--dark`, padding 22px): „← Zpět na turnaj“ (700 13px uppercase .08em, → landing `#skupiny`), wordmark right.
- H1 „Skupina {X}“; subtitle „{FIFA Cup (FC) | NHL Cup} · rozlosování a program zápasů“.
- Right: FIFA/NHL toggle (`aria-label="Hra"`), below it group tabs A B C D (`aria-label="Skupina"`) switching group in place.
- H2 „Tabulka“ (800 26px, margin 64px 0 20px). Same columns as landing (`Hráč Z V R P Skóre B`), plus position number (700 13px `--mu`, width 16) before logo (26px). Empty: „Volné místo“.
- Note: „První dva postupují do hlavního pavouka, třetí a čtvrtý do pavouka poražených. Rozhodují body (3 za výhru, 1 za remízu), pak rozdíl skóre a vzájemný zápas.“
- H2 „Program zápasů“ (margin 72px 0 8px); line „{Stanice FIFA|Stanice NHL} {groupIndex+1} · 15 zápasů po {15|20} minutách · {drawNote}“ where drawNote = drawn ? „každý s každým · výsledky se doplňují průběžně“ : „každý s každým · jména doplníme po losování“. (Group A → Stanice 1 … D → 4; FIFA 15 min, NHL 20 min.)
- 5 rounds „1. kolo“…„5. kolo“ (700 12px uppercase `--hi`), 3 matches each, row grid `80px 1fr 72px 1fr`: „Zápas {n}“ (n = 1..15), home (right-aligned), score „h : a“ (white) or „– : –“ (muted), away. Names = nick; before the draw placeholders „Hráč {X}{slot}“ e.g. „Hráč A1“…„Hráč A6“ (slot 1 shows the seeded player's nick).

---

## 4. Rules page (Pravidla)

- Header „← Zpět na turnaj“ (→ landing), wordmark.
- H1 „Pravidla“; subtitle „{FIFA Cup (FC) | NHL Cup} · zimní edice 2027“; FIFA/NHL toggle.
- Numbered list „01“…„11“ (number 800 14px `--hi` in 44px column; title 800 19px; text 15px/1.65 `--mu`):
  1. **Formát** — „Čtyři skupiny po šesti hráčích, každý s každým. První dva postupují do hlavního pavouka, třetí a čtvrtý do pavouka poražených, pátý a šestý končí. V pavoucích se hraje na jeden zápas.“
  2. **Jen jedna hra** — „Přihlásit se můžeš pouze do jedné soutěže: buď do FIFA Cupu (FC), nebo do NHL Cupu. Obě běží současně.“
  3. **Body a pořadí** — „3 body za výhru, 1 za remízu. Při rovnosti rozhoduje rozdíl skóre, pak vzájemný zápas, pak víc vstřelených gólů.“
  4. **Nastavení zápasu** — FIFA: „Rychlý zápas (Kick-off), poločas 6 minut, aktuální soupisky, bez Ultimate Team. Ostatní nastavení výchozí.“ / NHL: „Rychlý zápas (Play Now), třetiny 4 minuty, aktuální soupisky. Ostatní nastavení výchozí.“
  5. **Remíza v play-off** — FIFA: „Prodloužení a při dalším nerozhodném stavu penalty.“ / NHL: „Prodloužení a při dalším nerozhodném stavu samostatné nájezdy.“
  6. **Klub** (FIFA) / **Tým** (NHL) — „Klub si vybíráš při registraci a během turnaje ho neměníš. Každý může hrát jen jeden hráč.“ / „Tým si vybíráš při registraci a během turnaje ho neměníš. Každý může hrát jen jeden hráč.“
  7. **Ovladač** — „Herní stanice mají ovladače připravené. Můžeš si přinést i vlastní DualSense pro PS5.“
  8. **Dochvilnost** — „Kdo nenastoupí do 10 minut od plánovaného začátku zápasu, prohrává kontumačně 0:3.“
  9. **Technické potíže** — „Pauza je povolená jen při odpojení ovladače nebo jiné technické chybě. O dohrání nebo opakování zápasu rozhodne rozhodčí.“
  10. **Fair play** — „Respekt k soupeři i pořadatelům. Urážky a nesportovní chování můžou vést k vyloučení z turnaje.“
  11. **Rozhodčí** — „Sporné situace řeší hlavní rozhodčí turnaje. Jeho rozhodnutí je konečné.“
- CTA „Registrovat →“ → landing `#prihlaska` (margin-top 72).

## 5. Prizes page (Ceny — „O co se hraje“)

- Header as above. H1 „O co se hraje“; subtitle „Ceny pro obě soutěže doplníme“; FIFA/NHL toggle (changes theme only, content identical).
- 4 columns (numeral 900 `clamp(56px,6cqw,88px)` line-height .9 letter-spacing -0.05em; label 700 13px uppercase .1em `--mu`, margin-top 18; text 17px/1.5):
  - „1.“ (`--hi`) — „Vítěz“ — „[Doplnit cenu]“
  - „2.–3.“ (white) — „Medailová místa“ — „[Doplnit cenu]“
  - „48“ (white) — „Každý hráč“ — „[Doplnit cenu]“
  - „VS“ (`#ef5245`) — „Exhibice“ — „[Doplnit cenu]“
- CTA „Registrovat →“ → landing `#prihlaska` (margin-top 80).

---

## 6. Admin (Administrace)

No login in the prototype (must be added). Desktop layout only. Theme follows the selected competition.

### 6.1 Header & summary
- Header bg `--dark`, padding 18px 40px, bottom border rgba .1: ghost button „← Zpět na web“; title „Administrace“ + muted „· Stovky × Polárka eCup“ (800 18px); right toggle (`aria-label="Soutěž"`) „FIFA Cup“ / „NHL Cup“. Switching competition closes edit/delete/result panels and clears the flash message.
- Main: max-width 1200, padding 40px 40px 120px.
- 4 stats (grid minmax 170px): „{n}/24“ **Přihlášeno** (white); „{paid}“ **Zaplaceno** (`#3ecf7a`); „{n−paid}“ **Rezervace** (`#f5b942`); „{played}/60“ or „—“ (before draw) **Odehráno ve skupinách** (`--hi`). All per selected competition.
- Tabs (800 15px, active opacity 1 + 3px underline `--hi`, inactive .55): „Hráči ({n})“, „Losování“, „Výsledky“, „Pavouk“, „Partneři“, „Testování“. Switching tab clears message + pending delete.
- Flash bar (role=status) under tabs: text + „Zavřít“; border-left 3px `#3ecf7a` (ok) or `#f5b942` (error).

### 6.2 Tab „Hráči“
- H1 „Přihlášení hráči“ + note „Nová přihláška se automaticky uloží jako rezervace. Po zaplacení ji označ jako zaplacenou.“; empty: „Zatím se nikdo nepřihlásil.“
- Rows sorted by registration time; grid `36px 44px 1.3fr 1.3fr 1fr 130px auto`:
  `#n` · logo 36px/badge · **nick** (+ `★` `#f5b942` title „Nasazený hráč“ if seed) / team name „ · note“ · full name („—“ if empty) / e-mail · phone / age „{age} let“ or „{age} let · souhlas rodiče“ (yellow when <18) · status dot + „Zaplaceno“ (green) / „Rezervace“ (yellow) · actions.
- Actions: „Zaplaceno ✓“ (when reserved) / „Zrušit platbu“ (when paid) toggles status; „Upravit“; „Smazat“ (danger) → inline confirm „Opravdu smazat?“ „Ano, smazat“ „Ne“.
  - Flash: „{nick}: označeno jako zaplaceno, tým je obsazený.“ / „{nick}: platba zrušena, tým je zpět v rezervaci.“ / „{nick} byl smazán, tým je znovu volný.“
  - Delete blocked if player is in drawn groups: „Hráč už je rozlosovaný. Nejdřív zruš losování, nebo mu jen změň tým.“
- Edit panel (below the row, bg rgba .04, border-left 3px `--hi`, title „Upravit hráče“): „Přezdívka“; „Popisek (např. A-tým Valcířů)“; „Tým“ select (catalog teams of this game not used by other players + „Jiný tým (vlastní název a logo)“). For custom: „Název týmu“ (placeholder „např. SK Slavia Praha“), „Logo týmu (PNG, SVG, JPG)“ file input (`accept="image/*"`; image downscaled to max 240px, stored as PNG data-URL), preview + „Odebrat logo“. Buttons: seed toggle „☆ Označit jako nasazeného“ / „★ Nasazený hráč (zrušit)“, spacer, „Zrušit“, „Uložit změny“ (primary).
  - Validation: „Přezdívka nesmí být prázdná.“; „Napiš název vlastního týmu.“; „Vyber tým.“; „Nasazení můžou být maximálně 4 hráči (jeden do každé skupiny).“ Success: „Změny u hráče {nick} jsou uložené.“ Admin cannot edit name/e-mail/phone/age (only nick, note, team, seed).

### 6.3 Tab „Losování“
- H1 „Rozlosování skupin“; text „Nasazení hráči (★) jdou každý do jiné skupiny, ostatní se rozlosují náhodně. Losovat jde, až bude přihlášeno všech 24 hráčů.“
- Not drawn: button „Automaticky rozlosovat“ (enabled only with exactly 24 players, else disabled lookalike) + note (green if 24 & all paid, else yellow):
  - „Chybí ještě {24−n} hráčů do 24.“ / „Přihlášeno je víc než 24 hráčů, někoho odeber.“ / „Pozor: {k} hráčů ještě nezaplatilo. Losovat jde i tak.“ / „Všech 24 hráčů je přihlášeno a zaplaceno.“
  - Success: „Hotovo, skupiny jsou rozlosované. Na webu se už ukazují.“
- Drawn: 4 columns „Skupina A“… (800 22px `--hi`) listing 6 rows: logo 24px, nick (700), team (12px muted, right). Button „Zrušit losování“ → confirm text „Smaže se i {played} zapsaných výsledků. Opravdu?“ (if results exist) or „Opravdu zrušit losování?“ + „Ano, zrušit“ / „Ne“. Success „Losování je zrušené.“ (Undraw wipes results and brackets.)

### 6.4 Tab „Výsledky“ (group results, 3-step wizard)
- H1 „Výsledky skupin“. Not drawn: „Nejdřív je potřeba rozlosovat skupiny (záložka Losování).“
- Progress bar (max 420px, 6px, `--hi` fill = played/60) + „Odehráno {played} z 60 zápasů“.
- Button „+ Zapsat výsledek“ opens the panel „Zapsat výsledek · {FIFA Cup|NHL Cup}“ + „Zavřít“:
  1. „1. Skupina“ — square buttons A B C D.
  2. „2. Zápas“ — 15 match buttons (grid minmax 330px): „Zápas {n}“ · „{home} vs {away}“ · score „h : a“ (white) or „nezapsáno“ (muted); selected outlined 2px `--hi`.
  3. „3. Výsledek · Zápas {n}“ — home name (right-aligned) [number input 84×64, 800 32px, `aria-label="Skóre domácích"`] „:“ [input, „Skóre hostů“] away name; buttons „Uložit výsledek“, „Smazat výsledek“ (if exists).
  - Save validation: „Zadej skóre obou hráčů.“ (NaN or negative); if groups closed: „Skupiny jsou uzavřené. Pro opravu je nejdřív znovu otevři.“ Success: „Uloženo: {home} {h}:{a} {away}. Tabulka na webu je aktualizovaná.“ → wizard jumps to the next unplayed match **after** the current one in the same group (or clears selection).
  - Delete: „Výsledek smazán.“ (blocked when closed: „Skupiny jsou uzavřené.“). Draws allowed in groups.
- Footer block: when not closed — button „Odehrány základní skupiny → nasadit do pavouků“ (enabled only if all 60 results entered) + note „Všechny zápasy jsou zapsané.“ / „Zbývá zapsat {60−played} zápasů.“; success „Skupiny uzavřené. První dva jsou v hlavním pavouku, třetí a čtvrtý v pavouku poražených.“ When closed — „✓ Skupiny jsou uzavřené, hráči jsou nasazení v pavoucích.“ + „Znovu otevřít skupiny“ → „Skupiny jsou znovu otevřené, výsledky pavouků se smazaly.“ (both actions wipe bracket results).

### 6.5 Tab „Pavouk“
- H1 „Pavouk“. Before closing groups: „Pavouk se naplní automaticky, až v záložce Výsledky potvrdíš „Odehrány základní skupiny“.“
- Toggle „Hlavní pavouk“ / „Pavouk poražených“. Champion line (800 20px `#f5b942`): „🏆 Vítěz turnaje: {nick}“ / „🏆 Vítěz pavouka poražených: {nick}“.
- 3 columns „Čtvrtfinále“ (q1–q4), „Semifinále“ (s1, s2), „Finále“ (f, t). Card: name („Čtvrtfinále 1“…„Čtvrtfinále 4“, „Semifinále 1/2“, „Finále“ or „Finále poražených“, „O 3. místo“), two lines name/score (winner weight 800, others 500), score suffix „ (P)“ for tie-break winner; button „Zapsat výsledek“ / „Upravit výsledek“ only when both participants known.
- Result panel „Zapsat výsledek · {match name}“ + „Zavřít“: A [input `aria-label="Skóre prvního hráče"`] : [input „Skóre druhého hráče“] B. If scores equal: „Remíza, kdo vyhrál prodloužení / penalty?“ + two toggle buttons with the player names (sets `w:'h'|'a'`). Buttons „Uložit výsledek“, „Smazat výsledek“. Note „Změna výsledku smaže navazující zápasy, aby pavouk seděl.“
  - Validation: „Zadej skóre obou hráčů.“; „Při remíze vyber, kdo vyhrál prodloužení nebo penalty.“ Success „Výsledek uložen, vítěz postoupil dál.“ / delete „Výsledek smazán.“
  - Saving/deleting clears downstream: q1/q2 → s1,f,t; q3/q4 → s2,f,t; s1/s2 → f,t.

### 6.6 Tab „Partneři“
- H1 „Partneři turnaje“; „Partneři jsou společní pro FIFA i NHL a zobrazují se v patičce webu s proklikem na jejich stránky.“
- List rows (grid `120px 1fr 1.2fr 150px auto`): logo (max 110×44) or „bez loga“; name; URL; type „Titulární partner“ (`#f5b942`) / „Partner“ (muted); „Smazat“ (immediate, no confirm) → „{name} odebrán z partnerů.“ Empty: „Zatím žádní partneři. Na webu se zobrazují zástupné texty.“
- Form „Přidat partnera“: „Název“ (placeholder „např. Pivovar Radegast“), „Web (proklik)“ (type url, placeholder „https://“), „Typ“ select „Partner“ / „Titulární partner“, „Logo“ (file, image/*, preview). Button „Přidat partnera“. Validation „Vyplň název partnera.“; URL without scheme gets `https://` prepended. Success „{name} přidán mezi partnery, na webu už je vidět.“ Save error (any tab): „Uložení se nepovedlo (možná je logo moc velké).“

### 6.7 Tab „Testování“ (dev helpers — „Na ostrém webu nebudou“)
- H1 „Testování“; „Pomocná tlačítka, abys mohl celý turnaj proklikat bez skutečných hráčů. Platí pro právě vybranou soutěž ({FIFA Cup|NHL Cup}). Na ostrém webu nebudou.“
- „Doplnit demo hráče do 24“ → fills free catalog teams with demo players (nick from NICKS list + index, first „Demo“, last „Hráč {i}“, email `demo.{game}.{rand4}@example.cz`, phone „700 000 {100+i}“, age 14+(3i mod 25), every 3rd reserved, others paid) → „Doplněno demo hráčů do 24.“
- „Označit všechny jako zaplacené“ → „Všichni hráči jsou označení jako zaplacení.“
- „Vyplnit náhodné výsledky skupin“ (0–4 goals each, only empty matches) → „Všech 60 zápasů má náhodný výsledek.“; errors „Nejdřív rozlosuj skupiny.“, „Skupiny jsou už uzavřené.“
- „Vyplnit náhodné výsledky pavouků“ → „Oba pavouky mají náhodné výsledky.“; error „Nejdřív uzavři skupiny (záložka Výsledky).“
- „Obnovit výchozí stav (smaže všechna data)“ (danger) → confirm „Smazat všechny hráče, výsledky i partnery?“ „Ano, obnovit“ / „Ne“ → „Data jsou obnovená do výchozího stavu.“
Recommend implementing these as Symfony console commands / fixtures instead of UI.

---

## 7. Data model (prototype → suggested entities)
- **Player**: game (fifa|nhl), team code (nullable) or custom team {name, logo}, nick, first, last, email (unique globally), phone, age (string), note (display caption e.g. „A-tým Valcířů“), status (reserved|paid), seed (bool, ≤4 per game), created.
- **Group assignment**: per game, 4 groups × 6 ordered slots (slot order matters for schedule & tie-break).
- **Group result**: per game, key = group + match index 0..14 → {h, a}.
- **Competition state**: per game `done` (groups closed).
- **Bracket result**: per game × bracket (main|los) × key (q1–q4, s1, s2, f, t) → {h, a, w ('h'|'a'|'')}. Participants are derived, never stored.
- **Partner**: name, url, logo, type (title|partner), shared for both games.
- **Team catalog** (static): code, name, logo file, colours bg/fg/ac, FIFA tier (5★ first 8 / 4.5★ next 16), NHL division.

## 8. Algorithms (verbatim code in `design/es-reference.js`)
1. **Schedule** `ES.pairs` (0-based slots, [home, away]), rounds of 3: R1 1–6, 2–5, 3–4 · R2 1–5, 6–4, 2–3 · R3 1–4, 5–3, 6–2 · R4 1–3, 4–2, 5–6 · R5 1–2, 3–6, 4–5. Each player plays once per round. Slot 1 (seed) is always the home side.
2. **Points**: win 3, draw 1 each, loss 0; Z/V/R/P/gf/ga counted from entered results only.
3. **Standings sort**: points ↓, goal difference ↓, goals for ↓, slot index ↑. (No head-to-head implemented, see §10.)
4. **Draw**: needs exactly 24 players in the game (paid or not); first 4 seeds (array order) → slot 1 of A, B, C, D; others Fisher–Yates shuffled, each appended to the smallest group (ties → first). Resets results, done, brackets.
5. **Bracket seeding** (rank r of group G = `r. místo (G)`; main uses ranks 1–2, losers 3–4):
   q1 = A1 vs B2, q2 = C1 vs D2, q3 = B1 vs A2, q4 = D1 vs C2 (losers: A3 vs B4, C3 vs D4, B3 vs A4, D3 vs C4); s1 = W(q1) vs W(q2); s2 = W(q3) vs W(q4); f = W(s1) vs W(s2); t (O 3. místo) = L(s1) vs L(s2). Both brackets have a 3rd-place match.
6. **Bracket winner**: h > a, or h == a and w == 'h' (else away). A result counts only when both sides are known. Tie-break shown as „ P“ (web) / „ (P)“ (admin) next to the winner's score.
7. **Advancement/clearing**: editing/deleting a result deletes all downstream results (DOWN map). Closing or reopening groups wipes both brackets.
8. **Team availability**: a catalog team is unavailable (dimmed 20 %, hidden from select, counted in „Zbývá“) when any player of that game holds it, reserved or paid. Reserved also shows the clock badge.
9. **Display name** `ES.nick`: nick → „first last“ → „Hráč“; missing id → fallback.

## 9. Seed / demo data in the prototype
On first load: per game 4 seeded paid players with nick „[Přezdívka]“ — FIFA: RMA („A-tým Valcířů“), BAR („A-tým Rysů“), LIV („A-tým Valcířů“), BVB („A-tým Rysů“); NHL: CHI („A-tým Rysů“), BOS („A-tým Valcířů“), TOR („A-tým Rysů“), EDM („A-tým Valcířů“). Plus 4 reserved demo registrations: Lipina_07 (Tomáš Novák, ARS, tomas@example.cz, 777 123 456, 19), Valcir99 (Jakub Kubala, INT, jakub@example.cz, 603 222 111, 16), Rys_FM (Martin Horák, PIT, martin@example.cz, 731 555 010, 24), Polarka88 (Petr Černý, VGK, petr@example.cz, 720 444 333, 31). The seeds are the organising clubs' A-team players (exhibition „Valcíři vs Rysi“); real nicks still to be filled. Demo data is not for production.

---

## 10. Ambiguities, inconsistencies and prototype bugs (decide before building)

**Rules vs. code**
1. Tie-break order: Rules say „rozdíl skóre, pak vzájemný zápas, pak víc vstřelených gólů“; Skupina note says „body…, pak rozdíl skóre a vzájemný zápas“; code does points → GD → GF → slot (no head-to-head). The final fallback is slot order, which favours the seed in slot 1. Decide and implement head-to-head (incl. 3+ way ties).
2. Group draws are allowed (1 point) — consistent with rules. Bracket draws need the OT/penalty winner flag.
3. Both brackets have a 3rd-place match („O 3. místo“) — confirm that the losers' bracket really plays one too.

**Copy / content**
4. Step 3 says „Kluby 4–5★“ but tiers are 5★ and 4.5★. The footnote says „24 nejlépe hodnocených klubů ve FC 27“ and mentions „Inter jako Lombardia FC“, while the catalog name is „Inter Milán“.
5. Placeholders still in the design: „[FOTO: dynamický výřez hráče…]“, „[LOGO TITULÁRNÍHO PARTNERA]“, „[LOGO PARTNERA]“, „[Doplnit cenu]“ ×4, „[Přezdívka]“ for seeds; consent PDF link `href="#"`; „Ochrana osobních údajů“ not linked; the venue is still open („Místo turnaje bude upřesněno…“).
6. Timing: groups 9:45–14:45 = 5 h; schedule says 15 matches „po 15 minutách“ (FIFA, 3 h 45) / „po 20 minutách“ (NHL, 5 h) on one station per group (Stanice 1–4). The timeline shows one day while the lead mentions a possible two-day variant.
7. „48 · Každý hráč“ = 24 + 24 players.
8. Czech plurals and gender are hard-coded: „Chybí ještě {n} hráčů“, „Zbývá {n} klubů/týmů“, „Zbývá zapsat {n} zápasů“, „Pozor: {n} hráčů ještě nezaplatilo“, „{nick} byl smazán“, „{name} přidán/odebrán“. Use proper ICU plural/gender forms.
9. The admin toggle reads „FIFA Cup“/„NHL Cup“, while the public pages read „FIFA Cup (FC)“/„NHL Cup“.

**Behaviour / bugs to fix, not copy**
10. Stale team after a game switch: hero circles and band toggles change the game without clearing `form.team` (only the select's `onGame` clears it), so a FIFA code can be submitted under NHL. Reset the team on any game change and validate server-side that the team belongs to the game.
11. Reserved and paid both dim to 20% opacity and both leave the select. The legend suggests „volné“ (white) / reserved (clock) / „obsazeno, zaplaceno“ (dimmed). Confirm that reserved should also be dimmed (the prototype dims it and adds a badge).
12. Validation gaps:
    - Phone and age are optional, although step 1 asks for „kontakt“.
    - The under-18 check only fires when age is filled in.
    - Age has `min=6` and no max.
    - E-mail is unique across both games (intended: „Hrát se dá jen jedna hra“).
    - The 24 cap counts reservations.
    - „Jiný tým“ skips team uniqueness, and custom teams are free text.
    - No server-side race protection.
    - No e-mail confirmation or payment instructions; payment is marked by hand in admin.
13. The landing page's taken/reserved computation ignores the game. It is harmless because the codes never collide, but filter by game anyway.
14. Public bracket:
    - It never shows team logos (always a dashed circle) and never highlights winners.
    - The mobile round index is not reset when switching main/losers.
    - Names are nicks only.
15. Group pages hold game and group in component state, so they always open on FIFA, and the landing's „Rozlosování skupiny X →“ link doesn't carry the game. Put both in the URL.
16. Admin:
    - No authentication, yet the public header has a lock link to it. Decide whether to keep that link.
    - Desktop-only layout.
    - A player's team can be changed after the draw, but deleting is blocked.
    - Seeds are capped at 4, but the draw takes „first 4 in array order“.
    - Only the first title partner is shown on the web.
    - Logos are stored as data-URLs (≤240px PNG). Use proper file uploads.
    - Name, e-mail, phone and age are not editable in admin.
    - Partner delete has no confirm.
17. Seattle Kraken has no logo (falls back to a CSS badge). Source a logo or keep the badge.
18. The NHL division headings use `--red` `#bb261a` on the `#0e0e0e` background, which has low contrast. Consider `--hi`.
19. The PSN nickname and „DualSense pro PS5“ imply PS5 only. This is not stated explicitly elsewhere.
20. The JUV and TOT logos are white-only PNGs, invisible on light backgrounds. That's fine here because every background is dark, but it matters for e-mails or print.

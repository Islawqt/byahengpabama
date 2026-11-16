# Redesign plan and progress

A new session can resume from this file. Work happens on the **`redesign`**
branch, which was branched from `claude/funny-maxwell-hvu12p` (the first
working app). **Never commit to `main`**: it's the owner's fallback. The tag
`demo-fallback` marks `claude/funny-maxwell-hvu12p` (created locally; tag
pushes are refused from the build sandbox, so the owner pushes it, see below).

## Working rules

- One commit per step. Before each commit: tests green, width check green,
  contrast check green (see "Gates").
- Don't change business logic beyond what this plan lists.
- **Owner review points:** after D + 0 (done), and after B + audit + R (now).
  After approval, continue steps 1–10 and the final gate without stopping
  unless blocked.
- Keep this checklist updated in every step's commit.

## Progress

| Step | What | Status |
| --- | --- | --- |
| D | Local run readiness, later reworked by R | **done** |
| 0 | Foundation: tokens (light + dark), theme script + menu, UI components, error pages, `/styleguide`, contrast test, QA gate | **done** |
| B | Branding: `x-ui.logo` (white tile in dark mode, size read from the file), `scripts/make-icons.php` (favicon.ico, 180 apple-touch, 192/512 on white), manifest, titles "Page · ByahengPabama", all Laravel text/logo removed. **Logo is SVG everywhere in the app**: `pabama-logo.svg` (full detail, > 40 px), `pabama-logo-small.svg` (headers, 4 KB gzipped), `favicon.svg` (tab icon). PNG/ICO only where platforms require it (favicon.ico fallback, apple-touch, manifest 192/512, `og:image`) | **done** |
| Audit | Inputs, placeholder, caret, focus, error/disabled states, autofill (`:-webkit-autofill` + `--autofill-bg`), `color-scheme` for native pickers, password Show/Hide, checkbox, flash. Contrast test covers input text, placeholder, autofill, disabled. Login, forgot/reset/confirm/verify, change-password and profile rebuilt on the design system (Alpine removed) | **done** |
| R | Real app: MySQL/MariaDB 10.4, non-destructive install, first admin prompt, temp passwords + forced change, admin password reset, settings table, fare schedules (new formula), route/checkpoint/km/minutes editor, bus class, `app:*` and `sample:*` commands, backup/restore, `.env` backup + enforce, `start.bat`, docs (README, DEFENSE, DATABASE) | **done** |
| — | Owner review: Windows test on the laptop | approved ("Logo works") |
| P1 | Demo mode: `demo.bat` (port 8001, `byahengpabama_demo`, refreshed each start), guards, realistic data, Demo chip, last-admin guard | **done** |
| P2 | Language EN + FIL: `lang/*.json`, EN \| FIL switch (cookie `bp_lang`, `<html lang>`), Filipino bulletin fields, `docs/translations-review.csv`, coverage test | **done** (public, login, error pages; inspector in step 2) |
| 1 | P2 passenger tracker restyle + fetch-based live updates (no full reload), stale banner, works without JS, route line | **done — waiting for screenshot approval** |
| ✅ 2 | I1 inspector: light default, bus tiles, direction toggle, pinned confirm, success state (duplicate window is already 2 min via Settings) | |
| W | Android wrapper apps (after step 2): **ByahengPabama** (opens `/`) and **ByahengPabama Inspector** (opens `/inspector`). Plain Android WebView, full screen, a Server address screen (the laptop's address changes per Wi-Fi), cleartext HTTP allowed for the local network only, a "can't reach the server" screen, back button = page back. Built by a GitHub Actions workflow into APKs (the build sandbox can't download the Android SDK). Android only | approved, after step 2 |
| 3 | S1 login | done early (in the audit) |
| 4 | A1 bento dashboard + **corridor tile** + **alerts tile** (the admin shell A0 is done) | |
| 5 | A2 buses, A3 routes & fares, A4 accounts | done early (in R); restyle only if step 4 changes the shell |
| 6 | P1 landing restyle | **done — waiting for screenshot approval** |
| 7 | C bulletin board: admin CRUD/pin/publish, landing section, `/announcements`, `/announcements/{id}` with Open Graph | **done** (admin polish in step 7 after approval) |
| 8 | Fares: public `/fares` page, "Fare Update" draft post on save (the schedule model, admin form and formula exist) | |
| 9 | S2–S6 password/profile pages | done early (in the audit) |
| 10 | Cleanup | Breeze components, Alpine/axios and the old admin layout are already removed; remaining: the old inline-styled pages once steps 1, 2 and 6 replace them |
| ✅ 11 | Motion and loading (`motion.css`, `live.js`): page loading bar and skeleton, live sections that update in place (dashboard, landing route, tracker) with buses gliding to their new place, route line draws on the landing page, sliding segmented control, phone tab bar, link prefetching. **Delayed** status for a bus overdue at its next checkpoint. **Analytics** page with CSV export (`Analytics` service, `passenger_lookups`, `announcements.view_count`). | Done Nov 16 |
| ✅ 12 | Landing rebuilt around the Pabama bus photo (`landing.css`, `public/images/pabama-bus-*.webp`): greeting, friendlier rotating lines (EN/FIL), live notes around the bus, three shortcut tiles, announcements as a swipe carousel. The bus stands still on the road from its own photo (sky, hills and plants removed; no bus animation). Inspector page rebuilt as a remote control (screen, direction keys, bus keypad, Send key). | Done Nov 16 |
| ✓ | Final gate: fresh clone → setup → Playwright run of the DEFENSE.md script, all tests green | |

## Waiting on the owner

- **Official fare matrix:** then add a test that computed fares equal it for
  every stop pair, and set the rounding rule if it rounds.
- **Verified distances:** then update `CorridorSeeder` (new installs) and tell
  the owner to update km in Routes & fares (existing installs; the seeder
  never overwrites edits).
- **Tag:** `git push origin demo-fallback` from the laptop (the tag exists in
  this clone; pushing tags is refused from the sandbox).

## Architecture notes (R)

- **Database:** MySQL/MariaDB by default (`DB_CONNECTION=mysql`, database
  `byahengpabama`, root, no password). `app:install` creates the database if
  missing, runs `migrate --force` (never `migrate:fresh`), offers a one-time
  SQLite import, seeds reference data only where missing, asks for the first
  admin, then runs `optimize`. Tests use in-memory SQLite. `tests/Feature/Setup/MariaDbTest.php`
  runs against a real server when `MARIADB_TEST_PORT` is set (in the sandbox:
  docker `mariadb:10.4` on port 3307).
- **MariaDB 10.4 quirk:** the first NOT NULL timestamp gets `ON UPDATE
  CURRENT_TIMESTAMP`. Migration `2026_10_01_000008` fixes `reported_at`, and
  the MariaDB test asserts no column has it. Any new NOT NULL timestamp
  column needs an explicit default.
- **Settings:** `App\Support\Settings` (defaults in code, overrides in the
  `settings` table, edited under Admin → Settings). `config/byahe.php` is gone.
- **Fares:** `FareSchedule::current($class)`; `fare()` / `discountedFare()`
  implement the approved formula and rounding. `FareCalculator` caches per request.
- **ETAs:** `BusTracker::minutesBetween()` uses `route_stops.minutes_from_origin`
  when both stops have it, otherwise km ÷ average speed.
- **Sample data:** `SampleSeeder` + `sample_records` registry; `sample:clear`
  deletes exactly those rows (plus reports filed on sample buses);
  `sample:simulate` moves only sample buses.
- **Env:** `scripts/configure-env.php` backs up `.env` (keeps 10) and forces
  APP_ENV=production, APP_DEBUG=false, mysql, sync queue, log mail, and the
  database session/cache drivers, while keeping existing DB credentials.
- **Admin shell:** `x-layouts.admin` (sidebar ≥1024 px, wrapped nav below).
  Staff (inspector) pages outside the inspector screen use `x-layouts.staff`,
  and auth pages use `x-layouts.auth`.

## Approved decisions (unchanged)

- One design system; light default for inspectors; system fonts; no external
  requests; bus tiles; corridor + alerts tiles; notifications out of scope.
- Responsive 320–1920+ px, tables stack < 600 px (or < 900 px with `data-stack="md"`).
- Theme: a one-tap light/dark toggle (owner's change, Nov 2026; it replaced the Light / Dark / System menu). Follows the phone until tapped; tapping back to the phone's own setting follows it again. Inline head script, no flash.
- Route line: drawn like a metro map, vertical at every width, with two gentle 45-degree bends (`x-route-line`; row and lane sizes are shared between the Blade file and the CSS).
- Landing hero: one button (Track a bus), a random everyday headline per visit, and the direction switch swaps the live card in place (`data-swap` in `ui.js`).
- Asia/Manila everywhere.
- Fares: `fare = km <= base_km ? base_fare : base_fare + (km − base_km) × rate`, then round;
  discounted = fare × (1 − discount), then round. Ordinary seeded; aircon added by admins.

## Gates (run before every commit)

```bash
php artisan optimize:clear && php artisan test                    # includes token contrast
MARIADB_TEST_PORT=3307 php artisan test --filter=MariaDb          # real MariaDB 10.4
vendor/bin/pint --dirty
npm run build && php artisan optimize
php artisan serve --host=0.0.0.0 --port=8000 &
QA_ADMIN_EMAIL=… QA_ADMIN_PASSWORD=… QA_INSPECTOR_EMAIL=… QA_INSPECTOR_PASSWORD=… \
  NODE_PATH=$(npm root -g) node tools/qa/check.cjs --pages=<changed pages>
```

`tools/qa/check.cjs` runs 5 widths × 2 themes (× `--langs=en,fil`) and fails
on sideways scroll, external requests, console errors, over 200 ms, the wrong
theme or the wrong `<html lang>`. Only `inspector` is still marked `legacy`.

**Page weight:** `server.php` (the router `artisan serve` uses) gzips pages and
caches the hashed CSS/JS for a year. Track a bus with a trip picked: about
19 KB on the first visit (HTML 4 + CSS 10 + JS 2 + logo 3), about 4 KB after.

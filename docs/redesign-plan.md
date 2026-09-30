# Redesign plan and progress

A new session can resume from this file. Work happens on the **`redesign`**
branch, which was branched from `claude/funny-maxwell-hvu12p` (the working app).
**Never commit to `main`**: it's the owner's fallback demo.

## Working rules

- One commit per step. Before each commit: tests green, width check green,
  contrast check green (see "Gates").
- Don't change business logic beyond what this plan lists.
- Stop for owner review once, after steps D and 0 (styleguide contact sheet in
  both themes + `demo:check` output). After approval, continue to the end
  without stopping unless blocked.
- Keep this checklist updated in every step's commit.

## Progress

| Step | What | Status |
| --- | --- | --- |
| D | Local demo readiness: preflight, `setup.bat`/`demo.bat`/`simulate.bat`, `app:install`, `demo:check`, `demo:reset`, `demo:simulate`, offline-only assets, MariaDB + SQLite, `docs/DEMO.md` | **done** |
| 0 | Foundation: tokens (light + dark), theme script + menu, UI components, base layout, error pages (E1 moved here), `/styleguide`, contrast test, QA gate | next |
| — | **Owner review checkpoint** | — |
| 1 | P2 passenger tracker + fetch-based live updates (no full reload), stale banner, works without JS | |
| 2 | I1 inspector: light default, bus tiles, direction toggle, pinned confirm, success state, duplicate block **2 min** | |
| 3 | S1 login | |
| 4 | A0 admin shell + A1 bento dashboard + **corridor tile** + **alerts tile** | |
| 5 | A2 buses, A3 routes & fares (with **km editing**), A4 accounts | |
| 6 | P1 landing restyle | |
| 7 | C bulletin board: `announcements`, admin CRUD/pin/publish, landing section, `/announcements`, `/announcements/{id}` with Open Graph | |
| 8 | D fares: `fare_schedules` per bus class, `buses.class`, admin form, public `/fares`, "Fare Update" draft post | |
| 9 | S2–S6 password/profile pages (E1 error pages already done in step 0) | |
| 10 | Cleanup: old inline styles, unused Breeze components | |
| ✓ | Final gate: fresh clone → setup → Playwright run of the DEMO.md script, all tests green | |

## Approved decisions

- One design system, this repo only (passenger, inspector and admin are one Laravel app).
- Light theme is the inspector default; other pages follow the OS. Manual **menu** (Light / Dark / System, the current one checked, visible label), stored in `localStorage["bp-theme"]` inside try/catch. The theme is set by an inline `<head>` script before CSS, so there's no flash.
- System fonts only (IBM Plex dropped). No external requests at runtime.
- Bus tiles instead of a dropdown for inspectors.
- Corridor and alerts tiles included (small backend additions allowed).
- Notifications are out of scope.
- Responsive from 320 to 1920+ px: tables become stacked cards under 600 px; width limits are passenger/inspector 560, landing 1200, admin 1680.
- Asia/Manila time everywhere.

### Fares (step 8)
- `fare_schedules`, one row per bus class (`ordinary`, `aircon`) per effective date: `base_fare`, `base_km` (default 5), `rate_per_succeeding_km`, `discount_rate` (0.20), `rounding` (`none` / `quarter` / `peso`), `source_reference` (required), `effective_date` (required), `official_pdf_url` (optional), `created_by`.
- `fare = km <= base_km ? base_fare : base_fare + (km - base_km) × rate`, then round. Discounted = fare × (1 − discount_rate), then round.
- `buses.class` (default `ordinary`).
- Seed **ordinary only**: ₱12.00 for the first 5 km, ₱2.20 per succeeding km, effective 2026-03-19, source "LTFRB provincial fare adjustment, eff. 19 Mar 2026 — VERIFY MC no."
- The matrix is always calculated from `route_stops.km_from_origin`, never stored twice.
- Admins can edit km per stop (positive, increasing along the route).
- **Waiting on the owner:** Pabama's official fare matrix (then add a test that every stop pair matches it) and verified distances (then update `CorridorSeeder`).

## Gates (run before every commit)

```bash
php artisan config:clear && php artisan test          # all tests, includes the token contrast test
vendor/bin/pint --dirty
npm run build && php artisan optimize && php artisan demo:reset
php artisan serve --host=0.0.0.0 --port=8000 &
NODE_PATH=$(npm root -g) node tools/qa/check.cjs --pages=<changed pages>
php artisan optimize:clear                             # before running tests again
```

`tools/qa/check.cjs` runs 5 widths (320, 360, 768, 1280, 1920) × 2 themes and fails on horizontal
scroll, any external request, console errors, a server response over 200 ms, or the wrong theme.
Screenshots and contact sheets are saved to `storage/qa/` (git-ignored).

## Environment notes

- The owner's laptop is Windows x64 with XAMPP. PHP's built-in server there handles one request at a time.
- The sandbox has MariaDB 10.11 for checking migrations (`mysqld_safe --user=mysql &`).
- `php artisan optimize` caches config. `tests/TestCase.php` refuses to run while it's cached, because otherwise RefreshDatabase would wipe the demo database.

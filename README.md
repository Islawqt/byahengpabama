# ByahengPabama

Bus tracking and fares for Pabama Corporation's CDO Agora Terminal ↔ Kibawe line.

Line Inspectors stationed along the route mark each bus as it passes their
checkpoint. Passengers pick where they're waiting and see which buses are
coming, how far away they are, and what the fare will be. Estimates come from
checkpoint reports, not GPS.

## Who uses what

| Screen | URL | Who |
| --- | --- | --- |
| Landing page | `/` | Everyone |
| Track a bus | `/passenger` | Everyone, no login |
| Checkpoint report | `/inspector` | Line Inspectors and admins |
| Bus tracking, buses, routes & fares, accounts | `/admin` | Admins only |

There is no public sign-up. Admins create every account (inspectors and other
admins) under **Admin → Accounts**.

## Running it locally

Requirements: PHP 8.2+, Composer, Node.js 18+.

```bash
composer setup                   # installs dependencies, creates .env, migrates, builds assets
php artisan migrate:fresh --seed # loads the route and the demo data below
composer dev                     # serves the app at http://localhost:8000
```

If you already had the project set up before roles were added, just run
`php artisan migrate:fresh --seed`. It rebuilds the local database with the new
tables.

`composer dev` also runs Vite, the queue worker and the log viewer. To run only
the web server, use `php artisan serve`. The Blade assets are then served from
the last `npm run build`.

## Demo accounts

Every demo account uses the password **`password`**.

| Role | Name | Email |
| --- | --- | --- |
| Admin | Pabama Admin | `admin@byahengpabama.test` |
| Line Inspector | Jose Cañete | `jcanete@byahengpabama.test` |
| Line Inspector | Rosa Domingo | `rdomingo@byahengpabama.test` |
| Line Inspector | Mario Villaflor | `mvillaflor@byahengpabama.test` |

The seeder also adds five buses (07, 14, 22, 31, 45) with a few recent
checkpoint reports, so the passenger and admin pages have something to show.
The reports are timed relative to when you seed. Run
`php artisan migrate:fresh --seed` again before a demo so they look current.

**Change these passwords (or delete the accounts) before the app is used for real.**

### A two-minute demo

1. Open `/passenger` on your phone-sized window. Set **I'm waiting at**
   to Maramag and **Going to** to Kibawe. You see the buses coming and the fare.
2. In another browser (or a private window), log in as `jcanete@…`. Pick
   Bus 22, tap **Manolo Fortich**, and press **Mark Bus 22 at Manolo Fortich**.
3. The passenger page (which refreshes every 30 seconds) now shows Bus 22
   in transit with a new ETA.
4. Log in as `admin@…` to see the report under **Bus Tracking**, add a bus,
   or create an inspector account.

## How the numbers work

All settings live in `config/byahe.php`.

- **Fare:** distance × ₱2.45/km, with a ₱12 minimum. There's 20% off for
  students, seniors and PWDs.
- **Distance:** each checkpoint's km from the route's origin, stored per route in
  `route_stops`. Manolo Fortich (28 km), Malaybalay (92 km) and Valencia
  (108 km) match the existing fare matrix. **Maramag, Don Carlos and Kibawe are
  approximate.** Correct them in `database/seeders/CorridorSeeder.php`.
- **ETA:** remaining distance ÷ 40 km/h, minus the minutes since the report. A
  bus waiting at its terminal doesn't start the clock until it leaves.
- A bus is dropped from the passenger list once it has passed your stop,
  reached the end of the line, or has no report in the last 4 hours.
- Two taps for the same bus and checkpoint within 5 minutes are saved once.

## Tests

```bash
composer test
```

The tests cover role access, account creation, checkpoint reporting,
passenger ETAs and fares.

## Not built yet

- Editing routes, checkpoints and fare rates from the admin screens. For now
  they're changed in the seeder and `config/byahe.php`.
- Undoing or correcting a mistaken checkpoint report.
- Live updates without refreshing the page.
- Deployment to a server.

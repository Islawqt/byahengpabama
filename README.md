# ByahengPabama

Bus tracking and fares for Pabama Corporation's CDO Agora Terminal ↔ Kibawe line.

Line Inspectors at checkpoints along the route mark each bus as it passes.
Passengers pick where they're waiting and see which buses are coming, about
how long they'll take, and what the fare is. Estimates come from checkpoint
reports, not GPS.

| Screen | Address | Who |
| --- | --- | --- |
| Landing page | `/` | Everyone |
| Track a bus | `/passenger` | Everyone, no login |
| Checkpoint report | `/inspector` | Line Inspectors and admins |
| Bus tracking, buses, routes & fares, accounts, settings | `/admin` | Admins |

There is no public sign-up. Setup creates the first admin; admins create every
other account.

## Install (Windows laptop with XAMPP)

You need **XAMPP 8.2+** (PHP and MySQL), **Composer**, **Node.js 22 LTS** and
**Git**. [docs/DEFENSE.md](docs/DEFENSE.md#1-one-time-setup-on-a-fresh-laptop)
has the step-by-step install, including the php.ini lines to turn on.

1. Open the **XAMPP Control Panel** and click **Start** next to **MySQL**.
2. In a Command Prompt:
   ```bat
   cd C:\projects
   git clone https://github.com/Islawqt/byahengpabama.git
   cd byahengpabama
   setup.bat
   ```
3. Setup asks for **your name, email and a password** (at least 8 characters).
   That becomes the first admin account.

`setup.bat` backs up your `.env` and applies the required settings, checks
PHP, extensions, Composer, Node and MySQL, installs packages, builds the CSS/JS,
**creates the `byahengpabama` database if it's missing**, applies database
updates, and adds the reference data (route, checkpoints, fare). It is safe to
run again at any time: it **never deletes data**.

If an older SQLite database with records is found, setup offers a one-time
copy into MySQL (`php artisan app:import-sqlite`) and checks the row counts.

## Daily use

| Do this | How |
| --- | --- |
| Start the app | Start MySQL in XAMPP, then double-click **`start.bat`**. It prints the address for this laptop and for phones on the same Wi-Fi. It never changes data. |
| Stop the app | Press Ctrl+C in the `start.bat` window, or close it. |
| Back up | **`backup.bat`** → `backups\byahengpabama-YYYY-MM-DD-HHMM.sql`. Keeps the newest 30. |
| Restore | **`restore.bat`**: choose a backup and type YES. The current data is backed up first. |
| Update to new code | `git pull`, then `setup.bat`. |
| Check that everything is ready | `php artisan app:check` |
| Add another admin from the command line | `php artisan app:create-admin` |

Everything else is managed in the admin screens: buses, routes, checkpoints,
km and travel minutes, fare schedules, accounts (including password resets),
and settings.

### Staff accounts

- **New account:** Admin → Accounts → *Create an account*, with a temporary
  password. The person must choose their own password the first time they log in.
- **Forgot password:** email isn't set up, so an admin opens Admin → Accounts
  → *Manage* → *Reset password*, which sets a new temporary password and logs
  that person out everywhere.

### Sample data (only for rehearsing the defense)

| Command | What it does |
| --- | --- |
| `php artisan sample:load` | Asks you to type YES, **backs up first**, then adds 11 sample buses (numbered S07, S14, …) with recent reports. |
| `php artisan sample:simulate` | Moves the sample buses every 20 s. Real buses are never touched. |
| `php artisan sample:clear` | Removes only the sample records. |

Sample data never loads by itself. See [docs/DEFENSE.md](docs/DEFENSE.md).

## How the numbers work

Admins change these under **Routes & fares** and **Settings**.

- **Fare:** ₱12.00 for the first 5 km, then ₱2.20 per succeeding km (ordinary
  buses), with 20% off for students, seniors and PWDs, and optional rounding
  to ₱0.25 or ₱1. Each change is a new fare schedule with an effective date.
  **VERIFY:** the seeded values come from the reported LTFRB adjustment
  effective 19 Mar 2026. Confirm the memorandum circular number.
- **Distance:** each stop's km from the start of the route. **VERIFY:**
  Maramag, Don Carlos and Kibawe are estimates until the official matrix is entered.
- **ETA:** scheduled minutes between stops when both have them, otherwise
  distance ÷ 40 km/h. Then minus the minutes since the report. A bus waiting
  at its terminal doesn't start the clock until it leaves.
- A bus drops off the passenger list once it has passed your stop, reached
  the end of the line, or has no report in the last 4 hours.

The full schema, an ERD and a data dictionary are in [docs/DATABASE.md](docs/DATABASE.md).

## Development

```bash
composer test                                   # clears cached settings first
MARIADB_TEST_PORT=3306 php artisan test --filter=MariaDb   # migrations, upgrade and backup on a real MariaDB
```

`/styleguide` shows the design system when `APP_ENV=local`. On macOS/Linux,
`composer setup` does what `setup.bat` does.

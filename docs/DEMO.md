# Running the ByahengPabama demo on Windows

This guide gets the app running on a Windows laptop at `http://localhost:8000`,
reachable from phones on the same Wi-Fi, **with no internet needed during the
demo**. Setup itself needs internet once (to download packages).

---

## 1. One-time setup on a fresh laptop

### Install these (in this order)

| Tool | Where | Notes |
| --- | --- | --- |
| **XAMPP 8.2 or newer** | https://www.apachefriends.org | Only its PHP is required. MySQL is optional (see section 7). |
| **Composer** | https://getcomposer.org/Composer-Setup.exe | When it asks for PHP, pick `C:\xampp\php\php.exe` and let it **add PHP to your PATH**. |
| **Node.js 22 LTS** | https://nodejs.org | Keep the default options. |
| **Git for Windows** | https://git-scm.com/download/win | Keep the default options. |

After installing, **open a new Command Prompt** (old windows don't see the new PATH).

### Turn on the PHP settings the app needs

Open `C:\xampp\php\php.ini` in Notepad. For each line below, find it and delete
the `;` at the start if there is one. If a line isn't there at all, add it at the end.

```ini
extension=zip
extension=pdo_sqlite
extension=fileinfo
zend_extension=opcache
opcache.enable=1
```

Save the file. `setup.bat` checks all of this and tells you exactly which line
is missing, so if you're unsure, just run it and follow what it says.

> **Why OPcache?** Without it every page is about 5 times slower, and PHP's
> built-in server on Windows handles one request at a time.

### Get the code and run setup

```bat
cd C:\
mkdir projects
cd projects
git clone https://github.com/Islawqt/byahengpabama.git
cd byahengpabama
git checkout redesign
setup.bat
```

Keep the project **outside OneDrive** (e.g. `C:\projects`); OneDrive locks and
slowly syncs the thousands of files in `vendor` and `node_modules`.

`setup.bat` checks PHP, its extensions, Composer and Node, then installs
packages, builds the CSS/JS, creates the database with demo data, and finishes
with a readiness check. It takes 3–10 minutes the first time. Every problem is
printed with the exact fix, for example:

```
  [FAIL] PHP extension "zip" is not enabled (Composer needs it to unpack packages)
         Enable extension=zip in C:\xampp\php\php.ini:
         open the file, find the line ";extension=zip", delete the ";" at the start,
         save, then open a NEW Command Prompt and run setup.bat again.
```

---

## 2. Starting the demo

Double-click **`demo.bat`** (or run it in a Command Prompt). It:

1. resets the demo data so every bus report is timed relative to *now*,
2. prints the addresses and logins,
3. starts the web server.

```
  ByahengPabama demo is ready (data reset at 9:14 AM)

  On this laptop:            http://localhost:8000
  On phones (same Wi-Fi):    http://192.168.1.23:8000

  Logins (password for all: password)
    Admin            admin@byahengpabama.test
    Line Inspector   jcanete@byahengpabama.test
    Line Inspector   rdomingo@byahengpabama.test
```

**Keep that window open.** Closing it (or pressing Ctrl+C) stops the app.

The first time, Windows asks whether to allow PHP through the firewall:
tick **Private networks** and click **Allow**. Phones can't connect otherwise.

### Optional: make buses move by themselves

Double-click **`simulate.bat`** while `demo.bat` is running. Every 20 seconds it
files the report an inspector would file next, so buses move along the corridor
and the passenger and admin pages change on their own. Close its window to stop.

### Other useful commands

| Command | What it does |
| --- | --- |
| `php artisan demo:check` | Checks everything the demo needs and prints the phone address. |
| `php artisan demo:reset` | Fresh demo data (also done by `demo.bat`). |
| `demo.bat 8001` | Starts on port 8001 if 8000 is taken. |

---

## 3. The 5-minute demo script

Use two screens if you can: a **phone** as the passenger and the **laptop** for
the inspector and admin. (One laptop works too; see "Backup plan".)

| Time | Who | Do this | Point out |
| --- | --- | --- | --- |
| 0:00 | Passenger (phone) | Open the phone address, tap **Track a Bus**. Route *CDO Agora Terminal → Kibawe*, **I'm waiting at** *Valencia*, **Going to** *Maramag*. | Bus 14 is *Incoming*, and the fare is shown with the student/senior/PWD discount. No login is needed. |
| 1:00 | Inspector (laptop) | Log in as `jcanete@byahengpabama.test`. Pick **Bus 22**, direction *CDO Agora Terminal → Kibawe*, tap **Manolo Fortich**, press **Mark**. | One tap per field, big buttons for use outdoors. A repeat tap within 2 minutes isn't saved twice. |
| 2:00 | Passenger (phone) | Watch the list (or reload). | Bus 22 changes from *At Terminal* to *In Transit* with a new ETA. |
| 2:30 | Admin (laptop) | Log out, log in as `admin@byahengpabama.test`. | The report appears with the inspector's name. Buses 63 and 70 have had no report for hours. |
| 3:30 | Admin | **Bulletins → New post**: *Advisory*, "Road work near Maramag", publish. Open the landing page. | The post shows on the landing page. *(Available after redesign step 7.)* |
| 4:15 | Passenger | From the landing page, open **Fares**. | The LTFRB source and effective date are shown. *(Available after redesign step 8.)* |
| 4:45 | — | Wrap up. | Runs fully offline on a laptop; the phone reaches it over Wi-Fi. |

---

## 4. Pre-demo checklist

**The day before**

- [ ] `git pull`, then run `setup.bat` again (it rebuilds everything). **Setup erases the demo data.**
- [ ] `php artisan demo:check` shows no `[FAIL]` and no OPcache warning.
- [ ] Try the full demo script once, with the phone, on the network you'll use.
- [ ] Record the backup video (section 6).
- [ ] Charge the laptop and phone.

**10 minutes before**

- [ ] Connect the laptop to the demo network (or your phone hotspot).
- [ ] Run `demo.bat` **now**, so bus times look fresh.
- [ ] Open the phone address on the phone. Set the screen brightness to high and the screen timeout to 5 minutes.
- [ ] Close other heavy programs (games, video calls, many browser tabs).
- [ ] Optional: start `simulate.bat` if you want buses to move on their own.

---

## 5. Troubleshooting

| Problem | Fix |
| --- | --- |
| Phone shows "This site can't be reached" | 1) The phone must be on the **same Wi-Fi** as the laptop. 2) Allow PHP in the firewall: *Windows Security → Firewall & network protection → Allow an app through firewall → Change settings →* tick **Private** for *CLI* / `php.exe`. 3) Set the Wi-Fi to private: *Settings → Network & internet → Wi-Fi → (your network) →* **Private network**. |
| School Wi-Fi blocks connections between devices | Turn on your **phone's hotspot**, connect the laptop to it, run `php artisan demo:check` for the new phone address, and open it on the same phone. |
| `Port 8000 is already in use` | Another `demo.bat` is running. Close that window, or run `demo.bat 8001`. |
| "419 Page Expired" | The page was open during a reset. Press back and reload, then try again. |
| Pages have no styling | Run `npm run build`. |
| Changes to `.env` don't take effect | Run `php artisan optimize`. |
| Pages are slow | Turn on OPcache (section 1), then restart `demo.bat`. |
| Times are off by 8 hours | `.env` must have `APP_TIMEZONE=Asia/Manila`; then `php artisan optimize`. |
| "could not find driver" | Enable `extension=pdo_sqlite` in `C:\xampp\php\php.ini`. |
| Something else | Run `php artisan demo:check`; every problem is printed with its fix. The full error log is `storage\logs\laravel.log`. |

---

## 6. Backup plan

- **Record a screen video the day before** of the whole demo script. On Windows 11,
  use *Snipping Tool → Record* (Win+Shift+R); on Windows 10, *Xbox Game Bar*
  (Win+Alt+R records the current app). Keep a copy on a USB drive.
- **If phones can't connect**, run everything on the laptop: open the passenger
  page in Chrome, press F12 then Ctrl+Shift+M to show it at phone size, and use
  an **Incognito window** (Ctrl+Shift+N) for the inspector so both logins work
  side by side.
- **If the laptop fails**, play the video.

---

## 7. Optional: MySQL/MariaDB from XAMPP instead of SQLite

SQLite needs nothing running and is the default. To use XAMPP's MySQL:

1. Start **MySQL** in the XAMPP Control Panel.
2. Open http://localhost/phpmyadmin → **New** → name it `byahengpabama` → **Create**.
3. In `.env`, set:
   ```ini
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=byahengpabama
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Run `php artisan optimize`, then `demo.bat`.

If MySQL isn't started, `demo:check` says so; the same goes for a wrong
database name or password.

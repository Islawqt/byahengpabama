# Running ByahengPabama for the defense (Windows)

This guide gets ByahengPabama running on a Windows laptop at
`http://localhost:8000`, reachable from phones on the same Wi-Fi, **with no
internet needed while it runs**. Setup itself needs internet once, to download
packages.

---

## 1. One-time setup on a fresh laptop

### Install these (in this order)

| Tool | Where | Notes |
| --- | --- | --- |
| **XAMPP 8.2 or newer** | https://www.apachefriends.org | Provides PHP and MySQL (MariaDB). |
| **Composer** | https://getcomposer.org/Composer-Setup.exe | When it asks for PHP, pick `C:\xampp\php\php.exe` and let it **add PHP to your PATH**. |
| **Node.js 22 LTS** | https://nodejs.org | Keep the default options. |
| **Git for Windows** | https://git-scm.com/download/win | Keep the default options. |

Then **open a new Command Prompt**; windows that were already open don't see the new PATH.

### Turn on the PHP settings the app needs

Open `C:\xampp\php\php.ini` in Notepad. For each line below, find it and delete
the `;` at the start if there is one. If a line isn't there at all, add it at the end.

```ini
extension=zip
extension=pdo_mysql
extension=fileinfo
zend_extension=opcache
opcache.enable=1
```

Save the file. `setup.bat` checks all of this and names the exact line if one
is missing.

> **Why OPcache?** Without it every page is about 5 times slower, and PHP's
> built-in server on Windows handles one request at a time.

### Start MySQL, get the code, run setup

1. Open the **XAMPP Control Panel** and click **Start** next to **MySQL**.
   (Apache isn't needed.)
2. In a Command Prompt:
   ```bat
   cd C:\
   mkdir projects
   cd projects
   git clone https://github.com/Islawqt/byahengpabama.git
   cd byahengpabama
   git checkout redesign
   setup.bat
   ```
3. When setup asks, type **your name, email and a password** (at least 8
   characters; it isn't shown as you type). That's your admin login.

Keep the project **outside OneDrive** (e.g. `C:\projects`), because OneDrive
locks and slowly syncs the thousands of files in `vendor` and `node_modules`.

Setup takes 3–10 minutes the first time. It creates the `byahengpabama`
database in MySQL by itself. Every problem is printed with the exact fix, for
example:

```
  [FAIL] MySQL is not running on 127.0.0.1:3306
         Open the XAMPP Control Panel and click Start next to MySQL, then run setup.bat again.
```

Setup is safe to run again: it never deletes data.

---

## 2. Everyday: start, stop, back up

| Do this | How |
| --- | --- |
| **Start** | Start MySQL in XAMPP, then double-click **`start.bat`**. It prints the laptop and phone addresses. **Keep that window open.** |
| **Stop** | Ctrl+C in the `start.bat` window, or close it. |
| **Back up** | Double-click **`backup.bat`** (saved in the `backups` folder). |
| **Restore** | Double-click **`restore.bat`**, pick a backup, type YES. |

The first time you start it, Windows asks whether to allow PHP through the
firewall: tick **Private networks** and click **Allow**. Phones can't connect otherwise.

```
  ByahengPabama is starting

  On this laptop:            http://localhost:8000
  On phones (same Wi-Fi):    http://192.168.1.23:8000
```

---

## 3. Preparing a rehearsal or the defense

**Easiest: `demo.bat`.** Start MySQL, then double-click `demo.bat`. It fills a
separate `byahengpabama_demo` database with fresh, realistic data (every
start), prints the demo logins (password `demo1234`) and the phone address on
**port 8001**, and asks whether to start the bus simulator. Your real data in
`byahengpabama` is never touched. Use `start.bat` for real use.

The real app starts empty apart from the route, checkpoints and fare. To
rehearse with your own records instead, add **sample data**:

1. Log in as your admin. Under **Accounts**, create at least one **Line
   Inspector** (for example, your groupmate) with a temporary password. Log
   in as them once on the second device to choose their real password.
2. Optional, for rehearsal: in a second Command Prompt in the project folder:
   ```bat
   php artisan sample:load
   ```
   Type `YES`. It backs up first, then adds 11 sample buses (numbered S07,
   S14, …) with reports timed from *now*, including two that haven't reported
   for hours.
3. Optional: `php artisan sample:simulate` moves the sample buses every 20
   seconds until you close the window.
4. After the defense: `php artisan sample:clear` removes only the sample records.

Sample reports are timed from when you load them. Load them within the last
hour or two before you present, or run `sample:clear` and `sample:load` again.

---

## 4. The 5-minute script

Use two screens if you can: a **phone** as the passenger, and the **laptop**
for the inspector and admin. (One laptop also works; see "Backup plan".)

| Time | Who | Do this | Point out |
| --- | --- | --- | --- |
| 0:00 | Passenger (phone) | Open the phone address and tap **Track a Bus**. Route *CDO Agora Terminal → Kibawe*, **I'm waiting at** *Valencia*, **Going to** *Maramag*. | The buses coming, their ETAs, and the fare with the student/senior/PWD discount. No login needed. |
| 1:00 | Inspector (laptop) | Log in as your inspector. Pick a bus, a direction and a checkpoint, then press **Mark**. | Big buttons for outdoor use. A repeat tap within 2 minutes isn't saved twice. |
| 2:00 | Passenger (phone) | Watch the list (or reload). | The bus moved, and its ETA changed. |
| 2:30 | Admin (laptop) | Log in as your admin → **Bus tracking**. | The report with the inspector's name; buses with no recent report. |
| 3:15 | Admin | **Routes & fares**. | The LTFRB fare schedule and its source; km and travel minutes are editable. |
| 3:45 | Admin | **Bulletins → New post**: *Advisory*, with a Filipino title, publish, open the landing page. | The post is on the landing page right away; tap **FIL** to see it in Filipino. |
| 4:15 | Passenger | From the landing page, open **Fares**. | Source and effective date. *(Available after redesign step 8.)* |
| 4:45 | — | Wrap up. | Runs offline on a laptop; phones reach it over Wi-Fi. |

---

## 5. Checklists

**The day before**

- [ ] `git pull`, then `setup.bat` (it keeps your data).
- [ ] `php artisan app:check` shows no `[FAIL]` and no OPcache warning.
- [ ] Run through the whole script once, with the phone, on the network you'll use.
- [ ] Record the backup video (section 7).
- [ ] Run `backup.bat`.
- [ ] Charge the laptop and phone.

**30 minutes before**

- [ ] Start MySQL in XAMPP, then run `start.bat`.
- [ ] Connect the laptop to the defense network (or your phone hotspot) and note the phone address `start.bat` printed.
- [ ] If using samples: `php artisan sample:clear`, then `php artisan sample:load` so the times are fresh.
- [ ] Open the phone address on the phone. Set brightness high and the screen timeout to 5 minutes.
- [ ] Log in on each device you'll use. Close heavy programs.

---

## 6. Troubleshooting

| Problem | Fix |
| --- | --- |
| `MySQL is not running` | XAMPP Control Panel → **Start** next to MySQL. If it won't start, another MySQL is using port 3306: close it, or restart the laptop. |
| Phone shows "This site can't be reached" | 1) Same Wi-Fi as the laptop. 2) Allow PHP in the firewall: *Windows Security → Firewall & network protection → Allow an app through firewall → Change settings →* tick **Private** for `php.exe`. 3) Set the Wi-Fi to private: *Settings → Network & internet → Wi-Fi → (network) →* **Private network**. |
| School Wi-Fi blocks connections between devices | Turn on your **phone's hotspot**, connect the laptop to it, restart `start.bat` for the new address, and open it on the same phone. |
| `Port 8000 is already in use` | Another `start.bat` is open. Close it, or run `start.bat 8001`. |
| "419 Page Expired" | Go back, reload the page and try again. |
| Pages have no styling | `npm run build` |
| Changes to `.env` don't apply | `php artisan optimize` |
| Pages are slow | Turn on OPcache (section 1), then restart `start.bat`. |
| Someone forgot their password | Admin → Accounts → *Manage* → *Reset password*. |
| MySQL freezes, or `mysql_error.log` says "log sequence number is in the future" | XAMPP's MySQL files are damaged (usually from shutting down with MySQL running). 1) Save your data: `C:\xampp\mysql\bin\mysqldump -u root --databases byahengpabama > C:\xampp\rescue.sql` (or use the newest file in `backups`). 2) Stop MySQL, rename `C:\xampp\mysql\data` to `data_broken`, copy `C:\xampp\mysql\backup` to a new `data` folder, start MySQL. 3) `restore.bat C:\xampp\rescue.sql` (it creates the database if it's missing). Always click **Stop** next to MySQL before shutting down. |
| You forgot the only admin password | `php artisan app:create-admin` creates another admin. |
| Something else | `php artisan app:check` prints every problem with its fix. The full log is `storage\logs\laravel.log`. |

---

## 7. Backup plan

- **Record a screen video the day before** of the whole script. On Windows 11,
  use *Snipping Tool → Record* (Win+Shift+R); on Windows 10, *Xbox Game Bar*
  (Win+Alt+R records the current app). Keep a copy on a USB drive.
- **If phones can't connect**, run everything on the laptop: open the
  passenger page in Chrome, press F12 then Ctrl+Shift+M for the phone-size
  view, and use an **Incognito window** (Ctrl+Shift+N) for the inspector so
  both logins work side by side.
- **If the laptop fails**, play the video.
- **If the data gets messed up**, run `restore.bat` and pick the backup from the day before.

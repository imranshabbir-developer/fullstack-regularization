# START HERE — Clone on another laptop (ready for demo)

Follow these steps **in order**. Do not skip MySQL.

## Prerequisites (install once)

1. **XAMPP** with PHP 8.3+ and MySQL  
2. **Composer**  
3. **Node.js 20+**  
4. Start **MySQL** in the XAMPP Control Panel  

## Setup (one command)

```bash
git clone https://github.com/imranshabbir-developer/fullstack-regularization.git
cd fullstack-regularization
```

Double-click **`setup-laptop.bat`**  
(or run: `powershell -ExecutionPolicy Bypass -File .\setup-laptop.ps1`)

That script will:

- copy `.env.example` → `back-end/.env`
- create MySQL database `etpb_regularization`
- `composer install` + `npm install`
- `php artisan key:generate` (only if `APP_KEY` is empty)
- **load `database/snapshot`** ← the exact records, accounts and uploaded files saved on the last laptop (falls back to `migrate:fresh --seed` if there is no snapshot)
- `npm run build` (CSS + Chart.js dashboards)
- verify seed counts (12 accounts, demo applications, fee instruments, …)
- print login details

After setup, every report (glimpse, consolidated, case file, and all registers) downloads as **PDF / Word / Excel** without layout clipping. Optional check:

```bash
cd back-end
php tools/smoke-reports.php
```

If MySQL root has a password, put it in `back-end/.env` as `DB_PASSWORD=...` and re-run the script.

## Run

```bash
cd back-end
php artisan serve --port=8000
```

Open: **http://127.0.0.1:8000**

## Login (demo)

**All officers — password:** `Etpb@2026#Change`

| Email | Role |
|---|---|
| `admin@etpb.gov.pk` | Super Admin |
| `chairman@etpb.gov.pk` | Chairman |
| `secretary@etpb.gov.pk` | Secretary |
| `admin.lhr@etpb.gov.pk` | Administrator |
| `do.lhr@etpb.gov.pk` | Deputy Administrator / District Officer |

| Applicant | Password |
|---|---|
| `demo.applicant@example.com` | `Demo#Portal2026` |
| `imran.shabbir@example.com` | `Imran@Portal2026` |

Full list: [`ACCOUNTS.md`](ACCOUNTS.md)  
**Detailed end-to-end flow (every role, every step):** [`docs/PLATFORM_END_TO_END_FLOW.md`](docs/PLATFORM_END_TO_END_FLOW.md)  
Short demo walkthrough: [`docs/DEMO_FLOW_GUIDE.md`](docs/DEMO_FLOW_GUIDE.md)

## Moving between laptops (keep the same data and accounts)

| On the laptop you worked on | On the other laptop |
|---|---|
| 1. Double-click **`save-data.bat`** | 1. `git pull` |
| 2. `git commit -m "Update data snapshot"` | 2. Double-click **`setup-laptop.bat`** |
| 3. `git push` | 3. `php artisan serve --port=8000` |

`save-data.bat` writes every record, account and uploaded file to `database/snapshot/`.
`setup-laptop.bat` loads it, then applies any newer migrations. The records already on
that laptop are backed up first under `back-end/storage/app/private/db-backups/`; to put
them back: `php artisan etpb:data-import --from="<that backup folder>"`.

The snapshot travels with the repository. While the repository is public, keep only demo
data in it — make the repository private before real applicants' CNICs are entered.

## Reload the original demo data

```bash
cd back-end
php artisan migrate:fresh --seed --force
php tools/verify-seed.php
```

## What is already included

The clone carries `database/snapshot/` (live records from the last laptop) plus every migration and seeder. Setup loads the snapshot so the other laptop matches this one.

The committed snapshot currently has:

- 22 migrations → full schema, including wallet payments, intake deposits, Property Number, Street No., Block No., amendment requests and entry logs  
- 13 user accounts: the active Super Admin, Chairman, Secretary, Administrator, Deputy Administrator / District Officer and applicants, plus the suspended accounts of retired roles  
- 8 applications, 8 fee payments, 4 intake requests  
- 1 amendment request and 40 entry log records  
- Application `ETPB/PB-LAHORE/ROP/2026/0008`, including its notice, objection, hearing, 2 uploaded documents and thumb impression  
- 3 uploaded files in `database/snapshot/storage.zip`  
- Charts load after `npm run build` (done by setup script)

If the database port in `back-end/.env` cannot be reached, setup tries ports 3306 and 3307 and saves the port that accepts the connection. This covers XAMPP MariaDB on 3307 when another MySQL service uses 3306.

A fresh `migrate:fresh --seed` still rebuilds the original demo set (18 applications) if you need that instead of the snapshot.

You should **not** need to invent data by hand before the demo.

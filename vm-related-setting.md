# VM related settings — ETPB Regularization

Use this file on the virtual machine after you copy or pull the project. It covers XAMPP ports, Apache, MySQL, Laravel configuration, the new database migration, and how to run the portal.

Do **not** run `migrate:fresh` on a VM that already has live or demo records. That command wipes the database.

---

## 1. What changed in this update

- Applicant filing is now **5 steps**, not 6.
- Step 1 (**About you**) now also records the **Rs. 5,000 deposit**.
- The applicant **cannot submit** without recording that deposit.
- After step 1 the applicant may:
  - **Submit** particulars + deposit to the district office, or
  - **Continue** through steps 2 to 5.
- Payment methods now include **Pay order**, **Banker’s cheque**, **Demand draft**, **JazzCash**, and **Easypaisa**.
- Accounts still confirms the deposit. Recording it does **not** mark the file PAID.
- Existing draft applications that have no deposit can still record it on the last submit screen.

New migration (must be run on the VM):

```text
back-end/database/migrations/2026_12_21_100000_add_wallet_instruments_and_intake_deposit.php
```

It does two things:

1. Adds `JAZZCASH` and `EASYPAISA` to `fee_payments.instrument_type`.
2. Adds `intake_requests.deposit_payload` so a step-1 request keeps the deposit until the numbered application is created.

---

## 2. XAMPP ports on the VM

The client asked for these Apache ports:

| Service | Port |
|---|---|
| HTTP | **5599** |
| HTTPS | **5959** |
| MySQL / MariaDB | **3306** (unchanged) |

### 2.1 Apache HTTP

File: `C:\xampp\apache\conf\httpd.conf`

```apache
Listen 5599
ServerName localhost:5599
```

### 2.2 Apache HTTPS

File: `C:\xampp\apache\conf\extra\httpd-ssl.conf`

```apache
Listen 5959
```

Also change the SSL virtual host:

```apache
<VirtualHost _default_:5959>
ServerName www.example.com:5959
```

### 2.3 Restart and check

1. Stop Apache in XAMPP Control Panel, then start it again.
2. Start **MySQL**. phpMyAdmin fails with “connection refused” if MySQL is stopped.
3. Open:
   - `http://localhost:5599`
   - `https://localhost:5959` (XAMPP uses a self-signed certificate)
   - `http://localhost:5599/phpmyadmin`

If Apache will not start, another program is using 5599 or 5959. Free the port or pick a different pair and update both files above.

---

## 3. Copy the project onto the VM

Recommended path (same as this laptop):

```text
C:\xampp\htdocs\ETPB_Final_Dashboard\etpb-regularization
```

You need:

- XAMPP with PHP 8.3+ and MySQL/MariaDB
- Composer
- Node.js 20+

Start **Apache** and **MySQL** before setup.

---

## 4. Laravel `.env` on the VM

File: `back-end/.env`  
If it is missing, copy `back-end/.env.example` to `back-end/.env`.

Minimum values:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Karachi

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=etpb_regularization
DB_USERNAME=root
DB_PASSWORD=
```

Notes:

- If MySQL `root` has a password, put it in `DB_PASSWORD`.
- Keep the existing `APP_KEY`. Do not generate a new key on a VM that already has sessions, unless you intend to sign everyone out.
- If `APP_KEY` is empty:

```powershell
cd C:\xampp\htdocs\ETPB_Final_Dashboard\etpb-regularization\back-end
C:\xampp\php\php.exe artisan key:generate
```

Create the database if needed:

```sql
CREATE DATABASE IF NOT EXISTS etpb_regularization
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## 5. First-time setup on a blank VM

From the project root:

```powershell
powershell -ExecutionPolicy Bypass -File .\setup-laptop.ps1
```

That script installs PHP/JS packages, creates the database, loads `database/snapshot` when present (otherwise seeds demo data), and builds frontend assets.

---

## 6. Update an existing VM (this is the usual case)

Do **not** wipe data. Pull or copy the new code, then run the commands below.

```powershell
cd C:\xampp\htdocs\ETPB_Final_Dashboard\etpb-regularization\back-end

C:\xampp\php\php.exe artisan migrate --force
C:\xampp\php\php.exe artisan storage:link
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan view:clear
C:\xampp\php\php.exe artisan cache:clear

npm install
npm run build
```

Confirm the migration ran:

```powershell
C:\xampp\php\php.exe artisan migrate:status
```

You should see:

```text
2026_12_21_100000_add_wallet_instruments_and_intake_deposit
```

Optional check in MySQL:

```sql
SHOW COLUMNS FROM fee_payments LIKE 'instrument_type';
SHOW COLUMNS FROM intake_requests LIKE 'deposit_payload';
```

`instrument_type` must include `JAZZCASH` and `EASYPAISA`.

If Composer packages are missing:

```powershell
composer install
```

---

## 7. How to run the portal on the VM

### Option A — development servers (same as this laptop)

Terminal 1, backend:

```powershell
cd C:\xampp\htdocs\ETPB_Final_Dashboard\etpb-regularization\back-end
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2, frontend assets (only needed while editing CSS/JS):

```powershell
cd C:\xampp\htdocs\ETPB_Final_Dashboard\etpb-regularization\back-end
npm run dev
```

Open: [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login)

If you are not editing assets, `npm run build` is enough and Vite does not need to stay running.

### Option B — XAMPP Apache on ports 5599 / 5959

Apache currently serves `C:\xampp\htdocs`. The Laravel app document root is `back-end/public`, so Apache needs a vhost (or alias) that points there. Until that vhost is configured, use Option A.

XAMPP itself is available at:

- HTTP: `http://localhost:5599`
- HTTPS: `https://localhost:5959`

---

## 8. Applicant flow to verify on the VM

1. Sign in as an applicant.
2. Open `/apply/about-you`.
3. Confirm the wizard shows **5** steps.
4. Fill name, CNIC, parentage, mobile, postal address, property district.
5. Open **+ Rs. 5,000 Deposit**.
6. Confirm the dropdown includes JazzCash and Easypaisa.
7. Try **Submit** or **Continue** with no deposit — it must be refused.
8. Record a deposit, then Continue — step 2 (property) should open.
9. After the numbered application exists, Accounts should see the same deposit on the case file. Status stays PENDING until Accounts confirms it.

Officer / Accounts screens that must show the same record:

- Applicant dashboard and **My applications**
- District **Requests to call** queue (step-1 requests show the instrument number)
- Case file **Deposit** page
- Fee reports / registers

---

## 9. Demo logins (only if this VM uses the seeded demo data)

Officer password for seeded officers: see `ACCOUNTS.md`.

Applicant examples:

- `demo.applicant@example.com`
- `imran.shabbir@example.com`

Change these passwords before the VM holds real CNIC or possession records.

---

## 10. Common VM problems

| Symptom | What to do |
|---|---|
| phpMyAdmin “target machine actively refused it” | Start MySQL in XAMPP. Apache alone is not enough. |
| Apache starts but site is on port 80 | Recheck `Listen 5599` in `httpd.conf` and restart Apache. |
| `SQLSTATE` unknown column / invalid enum | Run `php artisan migrate --force` in `back-end`. |
| CSS missing | Run `npm install` and `npm run build` in `back-end`. |
| 419 / session errors after copy | Keep the original `APP_KEY`, then `php artisan config:clear`. |
| Uploaded files 404 | `php artisan storage:link` |
| Application cannot be submitted | Deposit must be recorded, and biometric must be captured on the last screen. |

---

## 11. Files touched by the deposit change

- `back-end/app/Http/Controllers/ApplyController.php`
- `back-end/app/Http/Controllers/FeeController.php`
- `back-end/app/Models/FeePayment.php`
- `back-end/app/Models/IntakeRequest.php`
- `front-end/views/apply/applicant.blade.php`
- `front-end/views/apply/fee.blade.php`
- `front-end/views/partials/deposit-fields.blade.php`
- `back-end/database/migrations/2026_12_21_100000_add_wallet_instruments_and_intake_deposit.php`

After every code copy onto the VM, run section 6 again.

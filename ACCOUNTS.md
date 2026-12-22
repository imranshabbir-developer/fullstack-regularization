# Login accounts

Every account that can sign in to the portal, what it is for, and what you will
see when you use it.

**Portal:** <http://localhost:8080>

Each password below was checked by actually signing in and loading the
dashboard, not copied from a seeder. If one stops working, re-run the seeders
(see [Recreating them](#recreating-them)).

> **These are commissioning credentials, not production ones.** They are written
> down here, and therefore live in the repository, precisely because they are
> meant to be replaced. Before the system carries a single real case, change
> every password and delete or disable the accounts nobody needs.

---

## Officers

All officer accounts use the **same password**.

**`Etpb@2026#Change`**

| Email | Role | District | What they do |
|---|---|---|---|
| `admin@etpb.gov.pk` | System Administrator (Super Admin) | — | Users, reference data, statutory settings, and entry logs |
| `chairman@etpb.gov.pk` | Chairman, ETPB | — | Super authority over every application. Amends records at any time, decides amendment requests, and reviews entry logs |
| `secretary@etpb.gov.pk` | Secretary to the Board | — | Supervises applications and can check and complete the process on behalf of the Deputy Administrator / District Officer |
| `admin.lhr@etpb.gov.pk` | Administrator | Lahore | Supervises applications and can check and complete the process on behalf of the Deputy Administrator / District Officer |
| `do.lhr@etpb.gov.pk` | Deputy Administrator / District Officer | Lahore | Receives applications submitted by applicants, checks them, confirms deposits, and completes the remaining process |

The Dealing Assistant, Accounts Officer, Legal Officer and Auditor roles are retired, and those accounts are suspended.

A Deputy Administrator / District Officer sees only their own district. The Chairman, the Secretary, the Administrator and the System Administrator see every district.

Every role except the Chairman can amend a saved entry for 3 working days after it was saved. After that the entry is locked, and a requested change goes to the Chairman. It takes place only when the Chairman allows it. Working days are Monday to Friday.

---

## Members of the public

Applicants, not officers. Use these to show the citizen-facing side without
registering an account first.

| Email | Password | Who | What you will see |
|---|---|---|---|
| `imran.shabbir@example.com` | `Imran@Portal2026` | **Imran Shabbir s/o Shabbir Hussain**, Awan Town, Lahore | Has not applied yet — the onboarding a first-time visitor meets, and the six-step wizard from the beginning |
| `demo.applicant@example.com` | `Demo#Portal2026` | Demo Applicant, Model Town, Lahore | A **regularized** case: rent fixed, arrears cleared, all six stages complete |
| `sohan.lal@example.com` | `Sohan#Portal2026` | Sohan Lal s/o Kishan Chand, House 22, Sant Nagar, Lahore | **Two drafts in progress** — the "continue your application" state |

Their particulars are recorded, so starting an application offers back their
name, parentage, CNIC and postal address rather than asking for them again.

Anyone can also create their own account at
[`/register`](http://localhost:8080/register).

---

## Signing in

Officer accounts on this machine go straight to their dashboard. On a **fresh
installation** they are forced to set a new password at first sign-in — that is
`UserSeeder`'s doing and has not been weakened. It is switched off here only so
that a demonstration is never interrupted. To put it back:

```bash
cd back-end
php artisan tinker --execute="DB::table('users')->whereIn('email',['admin@etpb.gov.pk','chairman@etpb.gov.pk','admin.lhr@etpb.gov.pk','do.lhr@etpb.gov.pk','da.lhr@etpb.gov.pk','accounts.lhr@etpb.gov.pk','legal.lhr@etpb.gov.pk','audit@etpb.gov.pk'])->update(['force_password_change'=>true]);"
```

Applicants are never forced to change, because a member of the public chooses
their own password when they register.

**The login route is rate limited to ten attempts a minute.** If you are trying
several accounts in quick succession and the form stops responding, that is the
portal defending itself — wait a minute and carry on.

---

## A five-minute route through the system

Sign in as each of these in turn to see one case travel end to end:

1. **`imran.shabbir@example.com`** — file an application. Six steps, then record the Rs. 5,000 pay order.
2. **`accounts.lhr@etpb.gov.pk`** — confirm the deposit. Nothing moves until this is done; that is the whole point of the `PENDING` / `PAID` distinction.
3. **`do.lhr@etpb.gov.pk`** — scrutiny, site inspection, then assess the rent from the FBR, DC and comparable rates. Issue the notice; the fifteen-day objection window and the sixty-day assessment clock both start here.
4. **`admin.lhr@etpb.gov.pk`** — approve, with reasons, inside the month.
5. **`chairman@etpb.gov.pk`** — *Reports → At a glance* for the one-page position, in PDF, Word or Excel.

---

## Recreating them

All accounts **and** the demonstration cases are seeded on a fresh clone:

```bash
cd back-end
php artisan migrate:fresh --seed
```

Or from the project root on Windows: run **`setup-laptop.bat`**.

- `UserSeeder` — the eight officer accounts
- `ApplicantAccountSeeder` — Imran, Demo Applicant, and Sohan Lal
- `DemoDataSeeder` — 23 applications across districts / workflow stages
- `PublicApplicantCaseSeeder` — Demo Applicant’s regularized case + Sohan’s two drafts

`ApplicantAccountSeeder` is safe to run again at any time. It matches on email
and CNIC, updates rather than duplicating, never resets a password someone has
since changed, and never touches an applicant record that an application already
points at — those particulars belong to a case on the file, not to a seeder.

---

*Accounts verified against the running portal on 19 August 2026.*

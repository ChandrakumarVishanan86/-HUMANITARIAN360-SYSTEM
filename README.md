# HUMANITARIAN360

NGO & humanitarian management system built with **PHP 8.2+, MySQL 8, PDO, Bootstrap 5, vanilla JS, Chart.js and PHPMailer**.
All third-party front-end libraries are bundled locally, so the app runs fully offline on WAMP (no CDN needed).

Modules: Authentication & users · Dashboard · Beneficiaries & households (assistance, assessments) · Projects · Events ·
Emergency response · Campaigns · Donations & receipts · Donors · Volunteers (assignments, attendance) · Inventory
(items, warehouses, stock ledger, low-stock alerts) · Reports (PDF + CSV) · Notifications (in-app + email) ·
Settings · Roles & permissions · Audit & login logs.

---

## 1. Install on WAMP (Windows)

**Requirements:** WAMP Server 3.3+ with PHP 8.2 or newer and MySQL 8.x (MariaDB 10.5+ also works).
In the WAMP tray icon → *PHP → PHP extensions* make sure these are ticked: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`
(all are on by default).

1. **Start WAMP** and wait for the tray icon to turn green. Make sure the PHP version is 8.2+ (tray → PHP → Version).
2. **Copy the project folder** so you end up with `C:\wamp64\www\humanitarian360\index.php`
   (unzip the ZIP, and move the inner `humanitarian360` folder into `C:\wamp64\www\`).
3. **Create the database** – open <http://localhost/phpmyadmin/> (user `root`, empty password on a default WAMP):
   - Click the **Import** tab → *Choose file* → select `C:\wamp64\www\humanitarian360\database\humanitarian360.sql` → **Import**.
   - This single file creates the `humanitarian360` database, all tables and the demo data. It is safe to re-run (it drops and recreates the tables).
4. **Configure the database connection** (only if your MySQL credentials differ from `root` / empty password):
   copy `config\config.local.example.php` to `config\config.local.php` and edit the values.
5. **Open** <http://localhost/humanitarian360/> and sign in.

> If the site shows *"Database connection failed"*, check the credentials in `config/config.local.php`, make sure MySQL is running (tray icon green) and that step 3 completed.
> If your MySQL runs on a non-default port (e.g. 3307), set `'port'` there too.

## 2. Demo login accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@h360.org` | `Admin@123` |
| Manager | `manager@h360.org` | `Manager@123` |
| Staff | `staff@h360.org` | `Staff@123` |
| Volunteer | `volunteer@h360.org` | `Volunteer@123` |
| Donor | `donor@h360.org` | `Donor@123` |

Extra: `staff2@h360.org / Staff@123`, `manager2@h360.org / Manager@123`; `pending@h360.org` is an unapproved volunteer (cannot sign in until an admin activates it).
**Change all passwords and set `'env' => 'production'` before real use** (see Security).

## 3. Roles & permissions

Permissions are stored in the database and editable at **Administration → Roles & Permissions** (admin only; takes effect immediately).
Defaults: Admin = everything · Manager = all programme modules incl. delete, no users/settings/audit · Staff = create/edit programme data, view reports, no delete ·
Volunteer = view projects, events, campaigns, emergencies and **only their own** volunteer record · Donor = view projects/events/campaigns and **only their own** donations.
Sensitive beneficiary fields (national ID, phone, e-mail, address) are masked server-side for roles without access; viewing a beneficiary profile is written to the audit log.

## 4. Email (PHPMailer)

Bundled in `includes/lib/PHPMailer`. Configure SMTP in **Settings → Email**, tick *Send email notifications* and use *Save & send test to me*.
In-app notifications always work; email is optional. With email disabled, "Forgot password" shows the reset link on screen **only while `env` is `local`**
(so you can test without SMTP). In production the link is emailed only.
Note: an unreachable SMTP server can slow requests that send notifications (8 s timeout); failures never block the action and are listed in the `email_log` table.

## 5. Payments

No real payment processing is integrated. Donations are *recorded* (cash, bank transfer, cheque, offline card, in-kind) with printable receipts.

## 6. Project structure

```
humanitarian360/
├── index.php  login.php  logout.php  dashboard.php  profile.php
├── auth/            forgot.php, reset.php, register.php
├── admin/           users, permissions, settings, audit, logins
├── modules/         beneficiaries, projects, events, emergencies, campaigns, donations,
│                    volunteers, inventory, reports (+export), notifications
├── api/             crud.php (generic secured JSON API), dashboard.php, notifications.php, search.php
├── includes/        bootstrap.php (security core), layout.php, entities.php (module definitions),
│                    crud.php (engine), reports.php, pdf.php, mailer.php, lib/PHPMailer
├── config/          config.php, config.local.example.php
├── assets/          css/, js/, images/, vendor/ (Bootstrap, Bootstrap Icons, Chart.js, Inter font – all local)
├── database/        humanitarian360.sql (import this), schema.sql, seed.sql
├── tools/           generate_seed.php, build_sql.sh (regenerate demo data)
├── tests/           run_tests.py (integration test suite)
└── uploads/         avatars/ logos/ (validated image uploads only)
```

Adding a field or a module is mostly declarative: edit `includes/entities.php` (columns, form fields, filters, validation hooks); the table, form, search, pagination, CSV and API follow.

## 7. Security summary

Password hashing (`password_hash`, bcrypt) · PDO prepared statements everywhere (sort/filter inputs are whitelisted) · CSRF tokens on every state-changing request ·
output escaping (`e()` / JS escaping) + a strict Content-Security-Policy (no inline scripts) · session hardening (strict mode, HttpOnly, SameSite=Lax, ID regeneration on login,
idle timeout, UA fingerprint) · login throttling (5 failures → 15-minute lock per email/IP) · server-side validation of every field · role-based authorization on every page and API call
plus row-level scoping for volunteers/donors · image-only upload validation (finfo + getimagesize, random file names, PHP execution disabled in `uploads/`) ·
`.htaccess` denies web access to `includes/`, `config/`, `database/`, `storage/`, `tools/`, `tests/` · audit log and login history · CSV formula-injection protection.

**Before going live:** set `'env' => 'production'` in `config/config.local.php`, change every demo password (or delete the demo users), use HTTPS, give MySQL a non-root user with a password, and delete `tools/` and `tests/`.

## 8. Testing

`python3 tests/run_tests.py [base_url]` runs ~170 HTTP-level checks (needs Python 3 + `requests`, and a reset demo database) covering login/logout, lockout, CSRF, role permissions & row scoping, every module's CRUD,
validation, search/filter/sort/pagination, stock-ledger rules, notifications, password reset, registration, uploads, XSS/SQL-injection probes, dashboard figures and all report exports.
See `TESTING.md` for what was and was not verified in the delivered build.

## 9. Troubleshooting

| Symptom | Fix |
|---|---|
| Blank page / 500 | Check `storage/logs/php-error.log`; confirm PHP ≥ 8.2 and the extensions above |
| Styles/icons missing | The folder must be named `humanitarian360` under `www`; otherwise set `'base_path'` in `config.local.php` (e.g. `'/myfolder'`) |
| "Database connection failed" | Wrong credentials/port, or the SQL file was not imported |
| Uploads fail | Make sure `uploads/` is writable (it is by default on WAMP) |
| Session keeps expiring | Increase `session_lifetime` in config |

Re-create the demo data any time: re-import `database/humanitarian360.sql` (this resets the database).

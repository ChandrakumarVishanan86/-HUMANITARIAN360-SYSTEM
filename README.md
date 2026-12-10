<div align="center">

# 🌍 HUMANITARIAN360

### One platform to run an NGO, from the first beneficiary to the final report.

Beneficiaries · Projects · Emergencies · Donations · Volunteers · Inventory · Reports

<br>

`PHP 8.2+` &nbsp;·&nbsp; `MySQL 8` &nbsp;·&nbsp; `PDO` &nbsp;·&nbsp; `Bootstrap 5` &nbsp;·&nbsp; `Vanilla JS` &nbsp;·&nbsp; `Chart.js` &nbsp;·&nbsp; `PHPMailer`

`Runs fully offline on WAMP` &nbsp;·&nbsp; `No CDN needed` &nbsp;·&nbsp; `Role-based access` &nbsp;·&nbsp; `Audit logged`

<br>

[**Install**](#-install-on-wamp) &nbsp;|&nbsp; [**Demo logins**](#-demo-login-accounts) &nbsp;|&nbsp; [**Modules**](#-modules) &nbsp;|&nbsp; [**Roles**](#-roles--permissions) &nbsp;|&nbsp; [**Security**](#-security) &nbsp;|&nbsp; [**Troubleshooting**](#-troubleshooting)

</div>

---

## 📑 Contents

1. [Overview](#-overview)
2. [Modules](#-modules)
3. [Install on WAMP](#-install-on-wamp)
4. [Demo login accounts](#-demo-login-accounts)
5. [Roles & permissions](#-roles--permissions)
6. [Email (PHPMailer)](#-email-phpmailer)
7. [Payments](#-payments)
8. [Project structure](#-project-structure)
9. [Security](#-security)
10. [Testing](#-testing)
11. [Troubleshooting](#-troubleshooting)

---

## ✨ Overview

**HUMANITARIAN360** is an NGO and humanitarian management system built with **PHP 8.2+, MySQL 8, PDO, Bootstrap 5, vanilla JS, Chart.js and PHPMailer**.

All third-party front-end libraries are **bundled locally**, so the whole app runs **offline on WAMP** with no CDN.

| | |
|---|---|
| 🧱 **Backend** | PHP 8.2+, PDO prepared statements, MySQL 8 (MariaDB 10.5+ also works) |
| 🎨 **Frontend** | Bootstrap 5, Bootstrap Icons, Chart.js, Inter font, all stored in `assets/vendor/` |
| ✉️ **Email** | PHPMailer bundled in `includes/lib/PHPMailer`, optional |
| 🔐 **Access** | Database-driven roles and permissions, editable at runtime |
| 🧾 **Reports** | PDF and CSV exports |

---

## 🧩 Modules

| | Module | What it covers |
|:-:|---|---|
| 🔑 | **Authentication & users** | Sign in, registration, forgot and reset password, profile |
| 📊 | **Dashboard** | Live figures and charts from the database |
| 👨‍👩‍👧 | **Beneficiaries & households** | Assistance records and assessments |
| 📁 | **Projects** | Programme and project tracking |
| 📅 | **Events** | Event planning and records |
| 🚨 | **Emergency response** | Emergency cases and response tracking |
| 📣 | **Campaigns** | Fundraising and awareness campaigns |
| 💝 | **Donations & receipts** | Recorded donations with printable receipts |
| 🤝 | **Donors** | Donor records and giving history |
| 🙋 | **Volunteers** | Assignments and attendance |
| 📦 | **Inventory** | Items, warehouses, stock ledger, low-stock alerts |
| 📈 | **Reports** | PDF and CSV exports |
| 🔔 | **Notifications** | In-app and email |
| ⚙️ | **Settings** | Organisation and email configuration |
| 🛡️ | **Roles & permissions** | Editable permission matrix |
| 🕵️ | **Audit & login logs** | Who did what, and every sign-in |

---

## 🚀 Install on WAMP

**Requirements:** WAMP Server 3.3+ with **PHP 8.2 or newer** and **MySQL 8.x** (MariaDB 10.5+ also works).

In the WAMP tray icon go to *PHP → PHP extensions* and make sure these are ticked (all are on by default):

`pdo_mysql` &nbsp;·&nbsp; `mbstring` &nbsp;·&nbsp; `fileinfo` &nbsp;·&nbsp; `openssl`

### Step by step

**① Start WAMP**
Wait for the tray icon to turn **green**. Check the PHP version is 8.2+ (tray → *PHP → Version*).

**② Copy the project folder**
Unzip the ZIP and move the inner `humanitarian360` folder into `C:\wamp64\www\` so you end up with:

```text
C:\wamp64\www\humanitarian360\index.php
```

**③ Create the database**
Open <http://localhost/phpmyadmin/> (user `root`, empty password on a default WAMP), then:

1. Click the **Import** tab
2. *Choose file* → `C:\wamp64\www\humanitarian360\database\humanitarian360.sql`
3. Click **Import**

> This single file creates the `humanitarian360` database, all tables and the demo data. It is safe to re-run: it drops and recreates the tables.

**④ Configure the database connection** *(only if your MySQL credentials differ from `root` / empty password)*
Copy `config\config.local.example.php` to `config\config.local.php` and edit the values.

**⑤ Open the app**
<http://localhost/humanitarian360/> and sign in with a [demo account](#-demo-login-accounts).

> [!TIP]
> If the site shows **"Database connection failed"**, check the credentials in `config/config.local.php`, make sure MySQL is running (tray icon green) and that step ③ completed.
> If your MySQL runs on a non-default port (for example `3307`), set `'port'` in the same file.

---

## 🔑 Demo login accounts

| Role | Email | Password |
|---|---|---|
| 👑 Administrator | `admin@h360.org` | `Admin@123` |
| 🧭 Manager | `manager@h360.org` | `Manager@123` |
| 🧑‍💼 Staff | `staff@h360.org` | `Staff@123` |
| 🙋 Volunteer | `volunteer@h360.org` | `Volunteer@123` |
| 💝 Donor | `donor@h360.org` | `Donor@123` |

**Extra accounts**

- `staff2@h360.org` / `Staff@123`
- `manager2@h360.org` / `Manager@123`
- `pending@h360.org` is an **unapproved volunteer** and cannot sign in until an admin activates it.

> [!WARNING]
> **Change all passwords and set `'env' => 'production'` before real use.** See [Security](#-security).

---

## 🛡️ Roles & permissions

Permissions are stored in the database and editable at **Administration → Roles & Permissions** (admin only). Changes take effect immediately.

| Role | Default access |
|---|---|
| 👑 **Admin** | Everything |
| 🧭 **Manager** | All programme modules including delete. No users, settings or audit |
| 🧑‍💼 **Staff** | Create and edit programme data, view reports. No delete |
| 🙋 **Volunteer** | View projects, events, campaigns and emergencies, and **only their own** volunteer record |
| 💝 **Donor** | View projects, events and campaigns, and **only their own** donations |

> [!NOTE]
> Sensitive beneficiary fields (**national ID, phone, e-mail, address**) are **masked server-side** for roles without access. Viewing a beneficiary profile is written to the audit log.

---

## ✉️ Email (PHPMailer)

PHPMailer is bundled in `includes/lib/PHPMailer`.

1. Open **Settings → Email** and enter your SMTP details
2. Tick **Send email notifications**
3. Use **Save & send test to me**

- In-app notifications **always work**. Email is optional.
- With email disabled, **Forgot password** shows the reset link on screen **only while `env` is `local`**, so you can test without SMTP. In production the link is emailed only.
- An unreachable SMTP server can slow requests that send notifications (8 s timeout). Failures never block the action and are listed in the `email_log` table.

---

## 💳 Payments

No real payment processing is integrated.

Donations are **recorded** (cash, bank transfer, cheque, offline card, in-kind) with **printable receipts**.

---

## 🗂️ Project structure

```text
humanitarian360/
├── index.php  login.php  logout.php  dashboard.php  profile.php
├── auth/            forgot.php, reset.php, register.php
├── admin/           users, permissions, settings, audit, logins
├── modules/         beneficiaries, projects, events, emergencies, campaigns, donations,
│                    volunteers, inventory, reports (+export), notifications
├── api/             crud.php (generic secured JSON API), dashboard.php,
│                    notifications.php, search.php
├── includes/        bootstrap.php (security core), layout.php, entities.php (module definitions),
│                    crud.php (engine), reports.php, pdf.php, mailer.php, lib/PHPMailer
├── config/          config.php, config.local.example.php
├── assets/          css/, js/, images/, vendor/ (Bootstrap, Bootstrap Icons, Chart.js,
│                    Inter font, all local)
├── database/        humanitarian360.sql (import this), schema.sql, seed.sql
├── tools/           generate_seed.php, build_sql.sh (regenerate demo data)
├── tests/           run_tests.py (integration test suite)
└── uploads/         avatars/ logos/ (validated image uploads only)
```

> [!TIP]
> **Adding a field or a module is mostly declarative.** Edit `includes/entities.php` (columns, form fields, filters, validation hooks) and the table, form, search, pagination, CSV and API follow.

---

## 🔐 Security

| Area | What is in place |
|---|---|
| **Passwords** | `password_hash` (bcrypt) |
| **Database** | PDO prepared statements everywhere, sort and filter inputs are whitelisted |
| **Requests** | CSRF tokens on every state-changing request |
| **Output** | Escaping (`e()` and JS escaping) plus a strict Content-Security-Policy with no inline scripts |
| **Sessions** | Strict mode, HttpOnly, SameSite=Lax, ID regeneration on login, idle timeout, UA fingerprint |
| **Login** | Throttling: 5 failures lock the email/IP for 15 minutes |
| **Validation** | Server-side validation of every field |
| **Authorization** | Role-based checks on every page and API call, plus row-level scoping for volunteers and donors |
| **Uploads** | Image-only (`finfo` + `getimagesize`), random file names, PHP execution disabled in `uploads/` |
| **File access** | `.htaccess` denies web access to `includes/`, `config/`, `database/`, `storage/`, `tools/`, `tests/` |
| **Accountability** | Audit log and login history |
| **Exports** | CSV formula-injection protection |

### ✅ Before going live

- [ ] Set `'env' => 'production'` in `config/config.local.php`
- [ ] Change every demo password, or delete the demo users
- [ ] Use **HTTPS**
- [ ] Give MySQL a **non-root user with a password**
- [ ] Delete `tools/` and `tests/`

---

## 🧪 Testing

```bash
python3 tests/run_tests.py [base_url]
```

Needs **Python 3 + `requests`** and a reset demo database. It runs **~170 HTTP-level checks** covering:

- Login, logout, lockout and CSRF
- Role permissions and row scoping
- Every module's CRUD
- Validation, search, filter, sort and pagination
- Stock-ledger rules
- Notifications, password reset and registration
- Uploads
- XSS and SQL-injection probes
- Dashboard figures and all report exports

See `TESTING.md` for what was and was not verified in the delivered build.

---

## 🩺 Troubleshooting

| Symptom | Fix |
|---|---|
| **Blank page / 500** | Check `storage/logs/php-error.log`. Confirm PHP ≥ 8.2 and the extensions listed above |
| **Styles or icons missing** | The folder must be named `humanitarian360` under `www`. Otherwise set `'base_path'` in `config.local.php` (for example `'/myfolder'`) |
| **"Database connection failed"** | Wrong credentials or port, or the SQL file was not imported |
| **Uploads fail** | Make sure `uploads/` is writable (it is by default on WAMP) |
| **Session keeps expiring** | Increase `session_lifetime` in the config |

> [!NOTE]
> **Reset the demo data any time** by re-importing `database/humanitarian360.sql`. This resets the database.

---

## Author
CHandrkumar Vishanan ( SLIATE )

<div align="center">

**HUMANITARIAN360** &nbsp;·&nbsp; Built to help organisations serve people better.

</div>

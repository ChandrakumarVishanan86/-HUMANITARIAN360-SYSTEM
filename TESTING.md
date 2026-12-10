# Testing summary – HUMANITARIAN360 v1.0

## What was actually run
Environment: PHP 8.3 CLI built-in web server + **MariaDB 10.11** on Linux, Chromium (Playwright) for UI checks.
Run `python3 tests/run_tests.py` to repeat the HTTP suite.

| Area | Result |
|---|---|
| PHP lint of every file | clean |
| Fresh import of `database/humanitarian360.sql` (31 tables, 56 foreign keys, demo data) | OK |
| Integration suite `tests/run_tests.py` (extracted ZIP copy, fresh DB) | **171 passed, 0 failed** |
| Every page opens as admin (29 pages) and every list API (24 entities) | OK, no PHP warnings in log |
| Browser: login, dashboard (stat cards, 8 charts, lists), create/validate/search/delete with confirm dialog, sidebar collapse, global search, notifications dropdown | OK, no console/CSP errors |
| Browser: mobile 390 px – drawer, tables, login | no horizontal overflow |
| PDF exports (all 8 reports) have valid `%PDF` header/trailer | OK (not opened in a PDF viewer beyond a structural check) |
| Email failure path (unreachable SMTP) | action succeeds, failure logged in `email_log` |

The suite covers: login/logout, lockout after 5 failures, CSRF (missing token → 419), role permissions for all 5 roles incl. editing the matrix,
row-level scoping (volunteer/donor), masked sensitive fields, CRUD + validation for every module, search/filter/sort/pagination, SQL-injection and XSS probes,
stock ledger rules (no overdraw, immutable entries, low-stock alert), notifications, registration + approval, password reset (one-time hashed token), uploads (PHP disguised as PNG rejected), dashboard numbers vs DB, all report CSV/PDF exports.

## NOT tested – please verify on your machine
* **Real WAMP / Apache / MySQL 8 on Windows.** Not available here. Things that differ: `.htaccess` rules (the PHP dev server ignores them – directory-deny and
  upload-execution protection are therefore untested), Windows path detection for the base URL (`/humanitarian360` auto-detect), and MySQL 8 itself (schema uses only MySQL 8/MariaDB-compatible syntax; queries are written to satisfy `ONLY_FULL_GROUP_BY`).
* Real SMTP delivery (PHPMailer code path is exercised only up to the connection failure).
* Browsers other than Chromium; Safari/Firefox visual differences.
* Load/performance under many concurrent users; pagination keeps queries small and the dashboard is cached per session for 20 s, but no benchmark was run.
* Screen-reader / full accessibility audit.

## Known limitations
* No real payment gateway (by design – donations are recorded, not processed).
* PDF export is a built-in lightweight writer: Latin text only, tabular layout, long cell text is truncated with "…" (CSV has full data).
* Dashboard/Reports currency is a display symbol (Settings); no multi-currency conversion.

## Design/motion layer (theme.css + fx.js)
Verified in headless Chromium: dashboard hero, sparklines, sidebar, list page and mobile (390px) render with no console/CSP errors and no horizontal overflow. Animation smoothness on low-end devices and other browsers was not tested; `prefers-reduced-motion` disables the heavy effects.

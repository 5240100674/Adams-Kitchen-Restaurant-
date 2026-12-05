# Adams Kitchen Bar & Lounge — Restaurant Management System
**ITE 300G | Group 18 | University of Skills Training and Entrepreneurial Development (USTED)** — PHP + MySQL web app (no framework).

## Features
- Customers, employees, tables, menu items, reservations, orders, invoices, payments (add / edit / delete / search)
- **Order detail page**: add and remove items, take payment, auto-create invoice + payment
- **Reports**: filter by customer, status and date; top items; CSV export
- **Login with roles** (Manager, Cashier, Waiter, Chef) — each role only sees the pages it needs
- **SMS service** (external API): reservation confirmed/cancelled and payment receipts, all recorded in an SMS log
- **Automated tests** and a GitHub Actions workflow that runs them on every push

## Setup (XAMPP / WAMP)
1. Start Apache and MySQL.
2. Import `db/adams_kitchen_db.sql` in phpMyAdmin (it creates `adams_kitchen_db` with sample data; re-importing resets the data).
3. Copy `config.sample.php` to `config.local.php` and set your MySQL user, password and port. This file is git-ignored.
4. Put the folder in `htdocs` and open `http://localhost/adams-kitchen/`.
5. First visit: create the Manager account. Then use **User Accounts** to add Cashier, Waiter and Chef logins.

## SMS
- Default `sms_provider = 'log'`: messages are only saved to the `sms_log` table (see **SMS Log** page). Good for demos and tests.
- To send real texts, create an [Arkesel](https://arkesel.com) account and set in `config.local.php`:
  `'sms_provider' => 'arkesel'`, `'sms_api_key' => '...'`, `'sms_sender_id' => '...'`.
- Triggers: reservation saved as Confirmed or Cancelled, and an order marked Paid.

## Roles
| Role | Pages |
|---|---|
| Manager | everything, including Reports, SMS Log, User Accounts |
| Cashier | Dashboard, Customers, Orders, Invoices, Payments |
| Waiter | Dashboard, Customers, Reservations, Orders, Tables, Menu |
| Chef | Dashboard, Orders, Menu |

## Tests
```
php tests/run_tests.php
```
Unit tests always run. Database tests run when MySQL is reachable (set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_PORT` if not the defaults) and roll back, so no data changes.

## Project layout
```
config.php / config.sample.php   settings (reads config.local.php or environment)
auth.php, login.php, logout.php  login + role check
functions.php                    helpers (phone format, totals, SMS text, roles, DB helpers)
sms.php                          SMS service
header.php                       sidebar + styles (loads auth.php for every page)
*.php                            one page per entity
db/adams_kitchen_db.sql          schema + sample data
tests/run_tests.php              automated tests
.github/workflows/ci.yml         runs syntax check + tests on GitHub
```

## Repository layout
- Root `*.php`, `db/`, `tests/`, `.github/` — the application, database, automated tests and CI.
- `documentation/` — SRS, UML diagrams, design document, reflections.
- `project-management/`, `lead-developer/`, `testing/`, `development/` — role folders (sprint plans, risk register, review checklist, test plan and results, backlog).

## Team workflow
Each member works on their own branch, opens a Pull Request into `main`, and gets one review before merging. Never commit `config.local.php`.

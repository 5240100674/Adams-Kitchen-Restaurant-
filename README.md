# Adams Kitchen Restaurant Management System

Group 18 - Group project (ICT 353 Web Programming / ICT 353 Systems Analysis).
A small working system that digitises a restaurant: customers and waiters place orders,
the kitchen sees a live queue, the cashier takes cash or mobile-money payment, and the
manager manages the menu and views sales.

## Core features
1. **Accounts and roles** - manager, waiter, chef, cashier, customer (hashed passwords, 12-hour sessions)
2. **Menu management** - manager adds, edits, hides items
3. **Ordering** - dine-in (table number) or pickup, totals calculated on the server
4. **Kitchen queue** - chef moves orders pending -> preparing -> ready; waiter marks served
5. **Billing and reports** - cash (with change) or mobile money, receipts, sales report

**External services (sandbox):** SMS notifications (`app/sms.py`) and mobile-money payments (`app/payments.py`).
**Database:** SQLite (`adams_kitchen.db`, created automatically).

## Run it (Python 3.9+, no installs needed)
```bash
git clone <repo-url> && cd adams-kitchen
python server.py            # open http://127.0.0.1:8000
python -m unittest discover -s tests -t . -v    # run the automated tests
```
Seeded staff accounts (password `ChangeMe123!`, change with `AK_SEED_PASSWORD` before first run):
`manager1`, `waiter1`, `chef1`, `cashier1`. Customers register on the home page.
Sandbox payment rule: a mobile-money number ending in `0000` is declined, any other succeeds.

## Try the demo flow
Register a customer -> add items -> place order -> log in as `chef1` (Start, Ready) ->
`waiter1` (Served) -> `cashier1` (Cash or MoMo) -> `manager1` (Refresh report, view SMS).

## Repository layout
| Path | Purpose |
|---|---|
| `server.py` | HTTP server and static files |
| `app/` | `db.py` schema/seed, `api.py` business rules + routes, `sms.py`, `payments.py` |
| `static/` | Web interface (HTML, CSS, JS) |
| `tests/` | Automated unit and end-to-end tests |
| `docs/` | SRS, design, UML, test plan, risks, sprints, demo script, GitHub guide, commit plan |

## Team
| Member | GitHub | Weeks 1-3 | Weeks 4-6 | Weeks 7-8 |
|---|---|---|---|---|
| Member A | @ | Project manager | Documentation lead | Tester |
| Member B | @ | Lead developer | Project manager | Documentation lead |
| Member C | @ | Tester | Lead developer | Project manager |
| Member D | @ | Documentation lead | Tester | Lead developer |
| Member E | @ | Developer | Developer | Developer |

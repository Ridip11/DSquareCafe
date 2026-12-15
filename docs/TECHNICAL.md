# Technical documentation

## Stack

| Layer | Technology | Same as 2023? |
|---|---|---|
| Server | PHP 8.1+ (tested on 8.3), no framework | Yes (PHP) |
| Database | MySQL 8.0 / MariaDB 10.6+, accessed with **MySQLi** prepared statements | Yes (MySQL, MySQLi) |
| Front end | HTML5, CSS3, plain JavaScript (ES5-compatible, no build step) | Yes (jQuery removed) |
| Fonts | Poor Story, Quicksand, self-hosted | Fonts from the poster |
| Tests | PHPUnit 10 (dev only, via Composer) | New |

Composer is only needed to run the tests. The website itself runs on plain PHP with the built-in autoloader in `src/autoload.php`.

## Directory layout

```
dsquare-cafe/
├── public/              ← the ONLY web root
│   ├── index.php, menu.php, product.php, cart.php, checkout.php,
│   │   place_order.php, order.php, news.php, reviews.php, about.php
│   ├── admin/           ← staff area: login, orders, order detail, reviews, logout
│   └── assets/          ← css/, js/, fonts/, images/
├── src/                 ← PHP classes and helpers (not web-accessible)
├── templates/           ← shared header/footer/cards
├── config/config.php    ← reads environment variables / .env
├── database/migrations/ ← 001 (original tables), 002 (restoration), 003 (seed)
├── bin/                 ← install-database.php, create-admin.php, seed-demo.php
├── legacy/              ← recovered 2022–23 material, never executed
├── tests/               ← Unit, Integration, Http
└── docs/
```

## Request flow

```mermaid
flowchart LR
    B[Browser] -->|HTTP| P[public/*.php]
    P --> BS[src/bootstrap.php]
    BS --> H[Security headers + session]
    BS --> S[Services: DBController, ProductRepository, OrderService, Cart, Csrf, AdminAuth]
    S -->|prepared statements| DB[(MySQL: dsquare)]
    P --> T[templates/*.php] -->|escaped HTML| B
```

Every page starts with `require dirname(__DIR__) . '/src/bootstrap.php';`, the 2026 equivalent of the original
`require_once 'assets/backend/db_connect.php'; $db_connect = new DBController();`. The variable name `$db_connect`
is kept.

## Checkout sequence

```mermaid
sequenceDiagram
    participant C as Customer
    participant Cart as cart.php
    participant Chk as checkout.php
    participant PO as place_order.php
    participant OS as OrderService
    participant DB as MySQL
    C->>Cart: POST add (product_id, quantity, csrf_token)
    Cart->>Cart: validate, store id=>qty in session (no prices)
    C->>Chk: GET
    Chk->>DB: read current prices
    Chk-->>C: form + one-time checkout_nonce + summary
    C->>PO: POST details + csrf_token + checkout_nonce
    PO->>PO: verify CSRF + nonce (consumed), validate fields
    PO->>OS: placeOrder(cart items, customer)
    OS->>DB: BEGIN
    OS->>DB: SELECT products ... FOR UPDATE
    OS->>DB: INSERT orders, INSERT order_items
    OS->>DB: COMMIT (or ROLLBACK on any error)
    PO-->>C: 303 to order.php?ref=XXXXXXXXXXXX
```

## Security model

| Threat | Protection | Where |
|---|---|---|
| SQL injection (the 2023 `product.php` concatenated `$_GET`) | MySQLi prepared statements with bound parameters only; ids validated as positive integers; `LIKE` wildcards escaped | `src/DBController.php`, repositories, `Validator::positiveInt` |
| Cross-site scripting | Every dynamic value printed through `e()` (`htmlspecialchars`, `ENT_QUOTES`); image paths whitelisted; strict CSP with no inline script or style | `src/functions.php`, templates, `bootstrap.php` |
| CSRF | Per-session 256-bit token on every POST form, compared with `hash_equals`; token rotated on login/logout; logout is POST-only | `src/Csrf.php`, `require_valid_post()` |
| Price tampering | The cart stores only product ids and quantities. Totals are calculated in integer cents from database prices, inside the order transaction, with the product rows locked | `src/Cart.php`, `src/OrderService.php`, `src/Money.php` |
| Double orders | One-time checkout nonce; POST-redirect-GET | `checkout.php`, `place_order.php` |
| Partial orders | `orders` and `order_items` written in one transaction; rolled back on any error | `OrderService::placeOrder` |
| Viewing other people's orders | Confirmation page only for references stored in the current session; references are random 12-character codes | `public/order.php` |
| Hardcoded credentials | Config from environment / git-ignored `.env`; least-privilege DB user; original password redacted from `legacy/` | `config/config.php`, `bin/install-database.php` |
| Staff password theft | `password_hash()` (bcrypt by default), automatic rehash, minimum 12 characters | `AdminAuth` |
| Brute force | 5 failed logins per IP **or** per username in 15 minutes locks login; constant-time comparison and dummy hash for unknown users | `AdminAuth::attempt` |
| Session hijacking / fixation | `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, id regenerated on login, logout and order placement | `bootstrap.php`, `AdminAuth` |
| Stale staff sessions | 30-minute idle timeout, 8-hour absolute timeout, account re-checked on every request (deactivation and role changes apply immediately) | `AdminAuth::user` |
| Privilege escalation | Role permissions (`MANAGER`, `STAFF`) checked on every staff page and action, e.g. only managers cancel orders or moderate reviews | `AdminAuth::PERMISSIONS`, `require_staff()` |
| Running legacy code | `legacy/` lives outside `public/`; `.htaccess` deny rules for Apache setups; a test checks nothing in `public/` includes it | `.htaccess`, `legacy/.htaccess`, `RepositorySafetyTest` |
| Clickjacking, MIME sniffing | `X-Frame-Options: DENY`, `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff` | `bootstrap.php` |
| Information leaks | Errors logged, generic message shown (details only with `APP_DEBUG=true`) | `bootstrap.php` |
| Review spam | Honeypot field, one review per session per 10 minutes, manager approval before publishing | `public/reviews.php` |

Not in scope for this demo: real payments (deliberately simulated), email notifications, HTTPS termination (use a real
web server in production), password reset for staff (create a new account with `bin/create-admin.php`).

## Roles

| Permission | MANAGER | STAFF |
|---|:---:|:---:|
| View orders | ✓ | ✓ |
| Mark paid / delivered | ✓ | ✓ |
| Cancel orders | ✓ | |
| Moderate reviews | ✓ | |

## Configuration

All settings come from environment variables, or from `.env` in the project root (git-ignored). See `.env.example`.

| Variable | Default | Purpose |
|---|---|---|
| `APP_ENV` | `production` | Informational |
| `APP_DEBUG` | `false` | Show exception details on error pages (never in production) |
| `DB_HOST`, `DB_PORT`, `DB_SOCKET` | `127.0.0.1`, `3306`, none | MySQL connection |
| `DB_NAME` | `dsquare` | Database |
| `DB_USER`, `DB_PASS` | `dsquare_app`, empty | Website's MySQL account |
| `CAFE_PHONE`, `CAFE_EMAIL` | placeholders | Footer contact details |
| `DB_ADMIN_USER`, `DB_ADMIN_PASS` | `root`, prompted | Only for `bin/install-database.php` |

## Tests

```
composer test              # everything
composer test:unit         # no database needed
```

| Suite | Needs MySQL | Covers |
|---|:---:|---|
| `tests/Unit` | No | Cart maths and limits, money in cents, input validation (incl. SQL-injection strings), CSRF tokens, role permissions, status transitions, escaping, and repository checks: legacy isolation, no hardcoded credentials, no query built from request data, every POST form has a CSRF field |
| `tests/Integration` | Yes | Migrations (fresh, re-run, upgrade from the 2023 `DB.sql`, refusal of destructive files), constraints, catalog queries, order transaction and rollback, server-side prices, status workflow, staff login, hashing, rate limits, idle/absolute timeouts, deactivation, role changes |
| `tests/Http` | Yes | Real HTTP requests to `php -S`: every page renders without PHP warnings, 404s, security headers and cookie flags, legacy and private files not served, XSS escaping, CSRF refusal, full checkout with fictional data, replay protection, staff authorization (login required, staff vs manager), POST-only logout |

Integration and HTTP tests create and drop a separate `dsquare_test` database. Set `DSQ_TEST_DB_ADMIN_USER` and
`DSQ_TEST_DB_ADMIN_PASS` to an account that may create databases; without them those tests are skipped, not failed.

All test data is fictional: names like "Asha Test-Customer", `.test` email domains, `555` phone numbers and documentation
IP ranges (`192.0.2.x`, `198.51.100.x`, `203.0.113.x`).

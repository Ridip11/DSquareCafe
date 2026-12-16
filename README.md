# D'Square Cafe

**An undergraduate Computer Science capstone (2022–2023), restored in 2026.**

A website for D'Square Cafe, a local bakery cafe in Bhaktapur, Nepal: browse local breakfast dishes, cakes and drinks,
read the cafe's food blog and customer reviews, fill a cart and place an order. Cafe staff manage orders in a
password-protected area.

![Restored home page](docs/screenshots/restored-home.jpg)

> **About this restoration.** The original project was built over two semesters at Southwest Minnesota State University.
> Part of the source was lost. In December 2026 the surviving PHP code, database script, research poster and demo video were
> used to restore it, with AI assistance (Claude). The recovered code is kept untouched in [`legacy/`](legacy/), and
> [`docs/PROVENANCE.md`](docs/PROVENANCE.md) shows exactly what is original and what was added. Git history starts in 2026;
> historical milestone dates are retrospective, not recovered Git history.

## The project

| | Capstone I (2022) | Capstone II (2023) | 2026 restoration |
|---|---|---|---|
| Focus | Front end | Back end | Make it complete, secure and runnable |
| Stack | HTML, CSS, JavaScript | PHP, MySQL, MySQLi | Same stack, no framework |
| Delivered | Home page and navigation, food menu with descriptions, food blog, customer reviews, responsive design, Undergraduate Research Conference poster | Dynamic product catalog, categories, product pages, related products, cart page, order database design | Working cart and simulated checkout, order management, staff login, security hardening, installer, tests, docs |

<table>
<tr>
<td width="50%"><img src="docs/screenshots/prototype-video-126.jpg" alt="2023 back-end prototype"><br><sub>2023 back-end prototype (from the demo video)</sub></td>
</tr>
</table>

## Features

**From the original project**

- Poster design: hero, "Menu Items" cards, blog carousel, "Customers Review", pastry-doodle footer, Poor Story typeface.
- Database-driven menu by category (Specials, Beverages, Desserts) with the original 12 products and photos.
- Product pages with category link and "Similar Delicacies".
- Cart page layout with Update / Empty Cart / Checkout.

**Completed or added in 2026** (marked in the code as `REPAIRED`, `RECONSTRUCTED FROM POSTER` or `NEW IN 2026 RESTORATION`)

- Session cart with server-side price calculation.
- **Simulated checkout** (clearly labelled; no payment is taken) writing to the original `orders` / `order_items` tables in one transaction.
- Order confirmation, visible only to the browser that placed the order.
- Staff area: order list and filters, status workflow (waiting payment → paid → delivered, or cancelled), review moderation.
- "Local Favourites" from the poster (Bara, Sel Roti, Samosa, Mo:mo, Jhol Momo, Chatpatey), menu search, nutrition notes.
- Blog posts and customer reviews stored in the database; visitors can submit reviews for approval.
- Responsive from phone to desktop, keyboard accessible, works without JavaScript.

## Security

The 2023 code had a SQL injection in `product.php`, a MySQL root password in source, and no escaping, sessions or CSRF
protection. The restoration adds:

- MySQLi **prepared statements** for every query; validated ids.
- Output escaping everywhere and a strict **Content-Security-Policy**.
- **CSRF tokens** on every form; one-time checkout token against double orders.
- Configuration from environment variables / `.env`; least-privilege database user; original password removed from every file.
- Staff accounts with `password_hash()`, **MANAGER / STAFF roles**, **login rate limiting**, **idle and absolute session timeouts**,
  session id regeneration, `HttpOnly` + `SameSite` cookies.
- Legacy code kept outside the web root and blocked by `.htaccess`.

Details: [`docs/TECHNICAL.md`](docs/TECHNICAL.md#security-model).

## Quick start (macOS)

```bash
brew install php mysql composer && brew services start mysql
cp .env.example .env                    # set DB_PASS
php bin/install-database.php            # non-destructive; asks for the MySQL root password
php bin/create-admin.php manager --role=MANAGER
php bin/seed-demo.php                   # optional: fictional demo orders
php -S 127.0.0.1:8000 -t public router.php         # open http://127.0.0.1:8000
```

Full guide with MAMP instructions and troubleshooting: [`INSTALL.md`](INSTALL.md).

## Tests

```bash
composer install
composer test:unit                                                  # no database needed
DSQ_TEST_DB_ADMIN_USER=root DSQ_TEST_DB_ADMIN_PASS='' composer test # unit + integration + HTTP
```

133 tests cover input validation, cart calculations, CSRF, authentication, authorization, rate limiting, session expiry,
order processing and rollback, migrations, and end-to-end HTTP flows. Test data is fictional.

## Database

The original four-table schema is preserved; the 2026 migration only adds columns, keys and tables.

```mermaid
erDiagram
    product_category ||--o{ products : contains
    orders ||--|{ order_items : has
    products ||--o{ order_items : "ordered in"
    products |o--o{ blog_posts : "featured in"
```

Full diagrams (original and restored), table reference and status workflow: [`docs/DATABASE.md`](docs/DATABASE.md).

## Repository map

| Path | What |
|---|---|
| `public/` | Web root: pages, staff area, CSS, JS, fonts, images |
| `src/`, `templates/`, `config/` | PHP classes, shared templates, configuration |
| `database/migrations/` | Non-destructive install scripts |
| `bin/` | Installer, staff account and demo data commands |
| `tests/` | PHPUnit unit, integration and HTTP tests |
| `legacy/` | Recovered 2022–23 material, never executed |
| `docs/` | Technical docs, database, provenance, asset licences, screenshots |

## Credits and licence

- Original project: Ridip Prajapati, B.Sc. Computer Science, Southwest Minnesota State University.
- 2026 restoration: Ridip Prajapati with AI assistance (Claude, Anthropic).
- Photos from Pexels, fonts from Google Fonts (OFL). Full list: [`docs/ASSETS.md`](docs/ASSETS.md).
- Code and original SVG artwork: [MIT](LICENSE).

Product names, prices and contact details are for demonstration only. This site does not take real orders or payments.

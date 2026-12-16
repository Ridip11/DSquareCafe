# Provenance: original work vs. 2026 restoration

This project has three layers. Every file in the repository belongs to one of them, and the code says which in a
header comment.

| Label | Meaning |
|---|---|
| **ORIGINAL (2022–2023)** | Written by Ridip Prajapati as an undergraduate. Kept byte-for-byte in `legacy/` (one secret redacted). |
| **REPAIRED FROM ORIGINAL** | 2026 version of an original file: same purpose, names and structure, with bugs and security problems fixed. |
| **RECONSTRUCTED FROM POSTER** | The Capstone I HTML did not survive. These parts were rebuilt in 2026 from the screenshots on the 2022 poster. |
| **NEW IN 2026 RESTORATION** | Did not exist in the original project. Added during the 2026 AI-assisted restoration. |

The restoration was done in December 2026 with an AI coding assistant (Claude, by Anthropic), working from the recovered
files and under the author's direction. Original Git history was lost. Retrospective milestone commits use documented academic dates but were created in December 2026.

## What survived and what did not

| Material | Status | Kept at |
|---|---|---|
| Research conference poster (Nov 2022) | Complete | Private archive |
| Capstone I HTML/CSS/JS (homepage, menu, blog, reviews) | **Lost** (author confirmed) | Only as poster screenshots |
| Capstone II PHP pages: `index.php`, `menu.php`, `news.php`, `product.php`, `cart.php` | Recovered | `legacy/` |
| `place_order.php`, `assets/backend/functions.php` | Recovered but **empty (0 bytes)**: never written | `legacy/` |
| `assets/backend/db_connect.php` | Recovered; MySQL password **redacted** | `legacy/assets/backend/` |
| `assets/style.css`, `assets/cart.js` | Recovered | `legacy/assets/` |
| `DB.sql` (schema + seed data) | Recovered, complete | `legacy/assets/backend/DB.sql` |
| MySQL Workbench screenshots | Recovered | `legacy/screenshots/` |
| Development demo video (4.5 min, no audio) | Recovered, not included (157 MB); stills in `docs/screenshots/` | — |
| `images/logo.png`, `images/hero-image.jpg` | **Lost** | Replaced (see `docs/ASSETS.md`) |

## Original undergraduate functionality

**Capstone I (front end, 2022), as shown on the poster**

- Home page with hero ("We Believe In Love At First Bite.") and navigation: Home, Product, Blogs, Review, Contact, search.
- Menu items with descriptions (Bara, Sel Roti, Samosa and more).
- Blog section (Mo:mo) with carousel.
- Customer review section.
- Footer with Quick Link, Order Online and Contact Info.
- Responsive design (objective on the poster).

**Capstone II (back end, 2023), as recovered**

- MySQL database `dsquare` with `product_category`, `products`, `orders`, `order_items`.
- MySQLi connection class `DBController` with `runQuery()` and `numRows()`.
- Dynamic catalog: products loaded per category (Specials, Beverages, Desserts).
- Individual product pages with a category join.
- "Similar Delicacies" (related products by category).
- Add to Cart form and a cart page layout (Update / Empty Cart / Checkout buttons), not yet functional.
- Order tables designed but never written to.

## Features introduced during the 2026 restoration

- Working session cart: add, update, remove, empty, live totals.
- Checkout form with validation and a clearly labelled **simulated** payment step.
- Order placement in one database transaction, prices read from the database.
- Order confirmation page visible only to the session that placed the order.
- Staff area: login, order list with status filter, order detail, status workflow, review moderation.
- Staff accounts with hashed passwords, MANAGER / STAFF roles, login rate limiting, idle and absolute session timeouts.
- Blog and review content stored in the database; customers can submit reviews (held for approval).
- Menu search, "Local Favourites" category with the Nepali dishes from the poster, nutrition notes.
- Security: prepared statements everywhere, output escaping, CSRF tokens, security headers, CSP, secure session cookies.
- Non-destructive database installer and migrations; least-privilege MySQL user.
- Automated tests (PHPUnit), CI workflow, documentation.

## File-by-file map

| 2026 file | Layer | Based on |
|---|---|---|
| `public/index.php` | RECONSTRUCTED FROM POSTER + REPAIRED | Poster home sections; `legacy/index.php` data queries |
| `public/menu.php` | REPAIRED FROM ORIGINAL | `legacy/menu.php` (category sections and anchors) |
| `public/product.php` | REPAIRED FROM ORIGINAL | `legacy/product.php` (layout, JOIN, similar items) |
| `public/cart.php` | REPAIRED + COMPLETED | `legacy/cart.php` (table, buttons, empty message) |
| `public/news.php` | REPAIRED + RECONSTRUCTED | `legacy/news.php` shell + poster blog section |
| `public/place_order.php` | NEW (original file was empty) | — |
| `public/checkout.php`, `order.php`, `reviews.php`, `about.php` | NEW / RECONSTRUCTED | Poster review section for `reviews.php` |
| `public/admin/*` | NEW | — |
| `public/assets/css/style.css` | RECONSTRUCTED FROM POSTER | Class names from `legacy/assets/style.css` |
| `public/assets/js/cart.js` | REPAIRED FROM ORIGINAL | `legacy/assets/cart.js` (broken jQuery stub) |
| `src/DBController.php` | REPAIRED FROM ORIGINAL | `legacy/assets/backend/db_connect.php` |
| `src/ProductRepository.php` | REPAIRED FROM ORIGINAL | Inline queries in the legacy pages |
| `src/functions.php` | NEW (original file was empty) | — |
| `src/Cart.php`, `OrderService.php`, `AdminAuth.php`, `Csrf.php`, `Validator.php`, `Money.php`, `Migrator.php`, `ContentRepository.php`, `bootstrap.php`, `admin.php`, `autoload.php` | NEW | — |
| `templates/header.php`, `footer.php`, `product-card.php`, `review-card.php` | RECONSTRUCTED FROM POSTER | Poster header, footer, cards |
| `database/migrations/001_original_tables.sql` | DERIVED FROM ORIGINAL | `legacy/assets/backend/DB.sql`, made non-destructive |
| `database/migrations/002_restoration.sql`, `003_seed_restoration.sql` | NEW | — |
| `config/config.php`, `.env.example`, `bin/*`, `tests/*`, `docs/*` | NEW | — |

## Content provenance (database seed)

Each row in `003_seed_restoration.sql` is tagged:

- `[poster]` text copied from the poster screenshots (Bara, Sel Roti, Samosa, Mo:mo descriptions; the Mo:mo blog text; the three reviews).
- `[video]` text read from product pages in the 2023 demo video (Easy to Go, Pie).
- `[2026]` text written during the restoration.

Two original product names were corrected in the seed (`'Churros '` and `'Macharoons '` had trailing spaces; the latter is
now "Macarons"). The original rows are otherwise unchanged, and the untouched data is still in `legacy/assets/backend/DB.sql`.

## Design decisions

- **Poster over prototype.** The 2023 video and CSS show an interim prototype (orange/brown, all caps) built to test the back end.
  The author confirmed the poster is the intended design, so the restored site follows the poster.
- **Schema kept.** No original table or column was renamed or dropped. The misspelt column `PRODCUT_STATUS` is kept so the original
  schema and code stay recognisable.
- **Currency.** The original priced items in US dollars; that is kept.
- **Contact details.** The poster's phone number and email were personal details and are replaced with placeholders (`.example` domain).

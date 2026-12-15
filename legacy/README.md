# Recovered original material (2022–2023)

**ORIGINAL. Kept for history only. Never executed by the restored site.**

These are the files recovered from the D'Square Cafe capstone, exactly as found, with one exception: the MySQL
password in `assets/backend/db_connect.php` was replaced with `[REDACTED]` before the repository was created.

| Path | From | Notes |
|---|---|---|
| `index.php`, `menu.php`, `news.php`, `product.php`, `cart.php` | Capstone II (2023) | Back-end prototype pages |
| `place_order.php` | Capstone II | Empty file (0 bytes): never written |
| `assets/backend/db_connect.php` | Capstone II | `DBController` MySQLi class; password redacted |
| `assets/backend/functions.php` | Capstone II | Empty file (0 bytes) |
| `assets/backend/DB.sql` | Capstone II | Original schema and seed data. Destructive (`DROP DATABASE`): do not run on data you want to keep |
| `assets/style.css`, `assets/cart.js` | Capstone II | Interim prototype styling; `cart.js` throws on load |
| `screenshots/` | Capstone II | MySQL Workbench table structures and the empty cart page |

Missing and not recoverable: the Capstone I HTML/CSS/JS shown on the poster, and the images `images/logo.png` and
`images/hero-image.jpg`. The 4.5-minute development video is not included because of its size (157 MB).

Known issues in this code (all fixed in the restored version, see `docs/PROVENANCE.md`):
SQL injection in `product.php`; unescaped output; hardcoded root credentials; cart never stores items; checkout and
order placement not implemented; `cart.js` syntax error.

A `.htaccess` here denies web access in case the folder ends up inside an Apache web root.

The original 2022 research poster is preserved privately pending third-party image licensing clearance.

# Database

MySQL 8.0 (also tested on MariaDB 10.11). Database name: `dsquare` (from the original project).

## 1. Original schema (Capstone II, 2023)

Recovered from `legacy/assets/backend/DB.sql` and confirmed by the MySQL Workbench screenshots in `legacy/screenshots/`.

```mermaid
erDiagram
    product_category ||--o{ products : "PRODUCT_CATEGORY"
    orders ||--o{ order_items : "ORDER_NUM"
    products ||--o{ order_items : "PRODUCT"

    product_category {
        int CATEGORY_ID PK
        varchar CATEGORY_DESCRIPTION
    }
    products {
        int PRODUCT_ID PK
        int PRODUCT_CATEGORY FK
        varchar PRODUCT_NAME UK
        varchar PRODUCT_IMG
        varchar PRODUCT_DESCRIPTION
        decimal PRODUCT_PRICE
        enum PRODCUT_STATUS "ACTIVE | DISCONTINUED"
    }
    orders {
        int ORDER_NUM PK
        varchar CUSTOMER
        varchar ORDER_SHIPPING_ADDRESS
        timestamp ORDER_DATE
        timestamp ORDER_REQUIRED_DATE
        timestamp ORDER_SHIPPING_DATE
        enum ORDER_STATUS "PAID | WAITING PAYMENT | SHIPPED | CANCELLED"
    }
    order_items {
        int ORDER_NUM FK
        int PRODUCT FK
        int QUANTITY
        decimal UNIT_PRICE
        decimal TOTAL_PRICE
    }
```

## 2. Restored schema (2026)

Everything in section 1 is unchanged; the migration only **adds**.

```mermaid
erDiagram
    product_category ||--o{ products : "PRODUCT_CATEGORY"
    orders ||--|{ order_items : "ORDER_NUM"
    products ||--o{ order_items : "PRODUCT"
    products |o--o{ blog_posts : "PRODUCT_ID (optional)"

    product_category {
        int CATEGORY_ID PK
        varchar CATEGORY_DESCRIPTION
    }
    products {
        int PRODUCT_ID PK
        int PRODUCT_CATEGORY FK
        varchar PRODUCT_NAME UK
        varchar PRODUCT_IMG
        varchar PRODUCT_DESCRIPTION
        varchar PRODUCT_NUTRITION "new"
        decimal PRODUCT_PRICE "CHECK >= 0 (new)"
        enum PRODCUT_STATUS
    }
    orders {
        int ORDER_NUM PK
        char ORDER_REFERENCE UK "new"
        varchar CUSTOMER
        varchar CUSTOMER_EMAIL "new"
        varchar CUSTOMER_PHONE "new"
        varchar ORDER_SHIPPING_ADDRESS
        varchar ORDER_NOTES "new"
        timestamp ORDER_DATE
        timestamp ORDER_REQUIRED_DATE
        timestamp ORDER_SHIPPING_DATE
        enum ORDER_STATUS "NOT NULL DEFAULT WAITING PAYMENT"
        decimal ORDER_TOTAL "new"
    }
    order_items {
        int ORDER_NUM PK, FK "composite PK (new)"
        int PRODUCT PK, FK
        int QUANTITY "CHECK 1..999 (new)"
        decimal UNIT_PRICE
        decimal TOTAL_PRICE
    }
    blog_posts {
        int POST_ID PK
        varchar POST_SLUG UK
        varchar POST_TITLE
        varchar POST_SUMMARY
        text POST_BODY
        varchar POST_IMG
        int PRODUCT_ID FK
        timestamp PUBLISHED_AT
    }
    reviews {
        int REVIEW_ID PK
        varchar CUSTOMER_NAME
        varchar CUSTOMER_LOCATION
        varchar REVIEW_TEXT
        tinyint RATING "CHECK 1..5"
        enum REVIEW_STATUS "PENDING | APPROVED | REJECTED"
        timestamp CREATED_AT
    }
    admin_users {
        int ADMIN_ID PK
        varchar USERNAME UK
        varchar PASSWORD_HASH
        enum ROLE "MANAGER | STAFF"
        tinyint IS_ACTIVE
        timestamp CREATED_AT
        timestamp LAST_LOGIN_AT
    }
    admin_login_attempts {
        int ATTEMPT_ID PK
        varchar IP_ADDRESS
        varchar USERNAME
        timestamp ATTEMPTED_AT
    }
    schema_migrations {
        varchar VERSION PK
        timestamp APPLIED_AT
    }
```

`reviews`, `admin_users`, `admin_login_attempts` and `schema_migrations` stand alone (no foreign keys).

## 3. Changes made by `002_restoration.sql`

| Table | Change | Why |
|---|---|---|
| `products` | `+ PRODUCT_NUTRITION`, `CHECK (PRODUCT_PRICE >= 0)` | Poster objective: nutritional values. Guard against bad prices. |
| `orders` | `+ ORDER_REFERENCE` (unique), `+ CUSTOMER_EMAIL`, `+ CUSTOMER_PHONE`, `+ ORDER_NOTES`, `+ ORDER_TOTAL`, status `NOT NULL DEFAULT 'WAITING PAYMENT'`, index on status/date | The 2023 table could not hold contact details or a total, and had no default status. The reference is an unguessable public id for the confirmation page. |
| `order_items` | `PRIMARY KEY (ORDER_NUM, PRODUCT)`, quantity and price `CHECK`s | The 2023 table had no key, so duplicates were possible. |
| new | `blog_posts`, `reviews` | Poster sections Blog and Customers Review. |
| new | `admin_users`, `admin_login_attempts` | Staff login and rate limiting for order management. |

Kept as-is on purpose: table and column names (including the `PRODCUT_STATUS` typo), types, the `INT(255)` display width,
and the original seed rows and ids.

## 4. Order status workflow

```mermaid
stateDiagram-v2
    [*] --> WAITING_PAYMENT : customer places order (simulated checkout)
    WAITING_PAYMENT --> PAID : staff
    WAITING_PAYMENT --> CANCELLED : manager only
    PAID --> SHIPPED : staff (shown as "Delivered")
    PAID --> CANCELLED : manager only
    SHIPPED --> [*]
    CANCELLED --> [*]
```

## 5. Installation and migrations

- `legacy/assets/backend/DB.sql` is the untouched 2023 script. It starts with `DROP DATABASE` and is **never run** by the installer.
- `php bin/install-database.php` creates the database and a least-privilege app user if missing, then applies the files in
  `database/migrations/` in order. Each file runs once and is recorded in `schema_migrations`. Files containing `DROP DATABASE`,
  `DROP TABLE` or `TRUNCATE` are refused.
- Running the installer again is safe: it changes nothing. It also upgrades a database that was created by the original 2023
  `DB.sql` without losing existing rows (covered by `tests/Integration/MigrationTest.php`).

## 6. Database users

| User | Privileges | Used by |
|---|---|---|
| `dsquare_app` (configurable) | `SELECT, INSERT, UPDATE, DELETE` on `dsquare.*` | The website |
| An admin account (e.g. `root`) | Full | Only `bin/install-database.php`, interactively |

The 2023 code connected as `root` with a password in the source file. That password was removed from every file in this repository.

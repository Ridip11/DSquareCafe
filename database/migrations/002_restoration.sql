-- =====================================================================
-- D'Square Café: 002_restoration.sql
-- NEW IN 2026 RESTORATION. Not part of the original capstone.
--
-- Runs after 001_original_tables.sql (the recovered DB.sql, made non-destructive).
-- Every change here is ADDITIVE: no original table or column is renamed
-- or dropped, so the Capstone II architecture stays intact.
-- Applied once by bin/install-database.php, which records it in schema_migrations.
-- =====================================================================

-- ---------------------------------------------------------------------
-- products: data-integrity guards + poster feature (nutritional info)
-- NOTE: the original column name PRODCUT_STATUS (sic) is kept on purpose.
-- ---------------------------------------------------------------------
ALTER TABLE `products`
    ADD COLUMN `PRODUCT_NUTRITION` VARCHAR(255) NULL AFTER `PRODUCT_DESCRIPTION`,
    ADD CONSTRAINT `products_price_chk` CHECK (`PRODUCT_PRICE` >= 0);

-- ---------------------------------------------------------------------
-- orders: contact details, total, public reference, default status
-- ---------------------------------------------------------------------
ALTER TABLE `orders`
    ADD COLUMN `ORDER_REFERENCE` CHAR(12) NULL AFTER `ORDER_NUM`,
    ADD COLUMN `CUSTOMER_EMAIL` VARCHAR(255) NULL AFTER `CUSTOMER`,
    ADD COLUMN `CUSTOMER_PHONE` VARCHAR(32) NULL AFTER `CUSTOMER_EMAIL`,
    ADD COLUMN `ORDER_NOTES` VARCHAR(500) NULL AFTER `ORDER_SHIPPING_ADDRESS`,
    ADD COLUMN `ORDER_TOTAL` DECIMAL(9,2) NOT NULL DEFAULT 0.00 AFTER `ORDER_STATUS`,
    MODIFY `ORDER_STATUS` ENUM('PAID','WAITING PAYMENT','SHIPPED','CANCELLED') NOT NULL DEFAULT 'WAITING PAYMENT',
    ADD UNIQUE KEY `orders_reference_uk` (`ORDER_REFERENCE`),
    ADD KEY `orders_status_idx` (`ORDER_STATUS`, `ORDER_DATE`),
    ADD CONSTRAINT `orders_total_chk` CHECK (`ORDER_TOTAL` >= 0);

-- ---------------------------------------------------------------------
-- order_items: the original table had no primary key, so the same
-- product could be inserted twice into one order.
-- ---------------------------------------------------------------------
ALTER TABLE `order_items`
    ADD PRIMARY KEY (`ORDER_NUM`, `PRODUCT`),
    ADD CONSTRAINT `order_items_quantity_chk` CHECK (`QUANTITY` BETWEEN 1 AND 999),
    ADD CONSTRAINT `order_items_price_chk` CHECK (`UNIT_PRICE` >= 0 AND `TOTAL_PRICE` >= 0);

-- ---------------------------------------------------------------------
-- blog_posts: the poster's "Blog" section (Capstone I) / news.php
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `blog_posts` (
    `POST_ID`      INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `POST_SLUG`    VARCHAR(120) NOT NULL,
    `POST_TITLE`   VARCHAR(255) NOT NULL,
    `POST_SUMMARY` VARCHAR(500) NOT NULL,
    `POST_BODY`    TEXT NOT NULL,
    `POST_IMG`     VARCHAR(255) NULL,
    `PRODUCT_ID`   INT NULL,
    `PUBLISHED_AT` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `blog_posts_slug_uk` (`POST_SLUG`),
    CONSTRAINT `blog_posts_product_fk` FOREIGN KEY (`PRODUCT_ID`) REFERENCES `products` (`PRODUCT_ID`) ON DELETE SET NULL
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- reviews: the poster's "Customers Review" section (Capstone I)
-- New reviews wait for staff approval before they are shown.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
    `REVIEW_ID`         INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `CUSTOMER_NAME`     VARCHAR(80) NOT NULL,
    `CUSTOMER_LOCATION` VARCHAR(80) NULL,
    `REVIEW_TEXT`       VARCHAR(500) NOT NULL,
    `RATING`            TINYINT NOT NULL,
    `REVIEW_STATUS`     ENUM('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
    `CREATED_AT`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `reviews_status_idx` (`REVIEW_STATUS`, `CREATED_AT`),
    CONSTRAINT `reviews_rating_chk` CHECK (`RATING` BETWEEN 1 AND 5)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- admin_users + admin_login_attempts: staff login for order management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
    `ADMIN_ID`      INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `USERNAME`      VARCHAR(60) NOT NULL,
    `PASSWORD_HASH` VARCHAR(255) NOT NULL,
    `ROLE`          ENUM('MANAGER','STAFF') NOT NULL DEFAULT 'STAFF',
    `IS_ACTIVE`     TINYINT(1) NOT NULL DEFAULT 1,
    `CREATED_AT`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `LAST_LOGIN_AT` TIMESTAMP NULL,
    UNIQUE KEY `admin_users_username_uk` (`USERNAME`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `admin_login_attempts` (
    `ATTEMPT_ID`   INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `IP_ADDRESS`   VARCHAR(45) NOT NULL,
    `USERNAME`     VARCHAR(60) NOT NULL,
    `ATTEMPTED_AT` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `admin_login_attempts_ip_idx` (`IP_ADDRESS`, `ATTEMPTED_AT`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4;

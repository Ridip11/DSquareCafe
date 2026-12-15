-- =====================================================================
-- D'Square Café: 001_original_tables.sql
-- DERIVED FROM ORIGINAL: legacy/assets/backend/DB.sql (Capstone II, 2023)
--
-- Same four tables, same columns, same types, same seed rows as the
-- original. Only the destructive and interactive parts were removed so the
-- installer can run it safely on an existing database:
--   - no DROP DATABASE / CREATE DATABASE / USE (the installer picks the DB)
--   - CREATE TABLE IF NOT EXISTS (as in the original)
--   - seed rows are only inserted when missing
--   - the two optional TIMESTAMP columns say NULL explicitly, so MySQL and
--     MariaDB behave the same (this matches the 2023 screenshots: Null = YES)
--   - the trailing SELECT queries were dropped
-- The untouched original is kept at legacy/assets/backend/DB.sql.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `product_category`(
            CATEGORY_ID INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
            CATEGORY_DESCRIPTION VARCHAR(255)
        )ENGINE=INNODB;

CREATE TABLE IF NOT EXISTS `products`(
            PRODUCT_ID INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
            PRODUCT_CATEGORY INT NOT NULL,
            PRODUCT_NAME VARCHAR(255) UNIQUE NOT NULL,
            PRODUCT_IMG VARCHAR(255),
            PRODUCT_DESCRIPTION VARCHAR(255),
            PRODUCT_PRICE DECIMAL(7,2) NOT NULL,
            PRODCUT_STATUS ENUM('ACTIVE','DISCONTINUED') DEFAULT 'ACTIVE',
            CONSTRAINT `PRODUCT_CATEGORY_FK` FOREIGN KEY (PRODUCT_CATEGORY) REFERENCES `product_category` (CATEGORY_ID)
        )ENGINE=INNODB;

CREATE TABLE IF NOT EXISTS `orders`(
            ORDER_NUM INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
            CUSTOMER VARCHAR(255) NOT NULL,
            ORDER_SHIPPING_ADDRESS VARCHAR(255) NOT NULL,
            ORDER_DATE TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ORDER_REQUIRED_DATE TIMESTAMP NULL,
            ORDER_SHIPPING_DATE TIMESTAMP NULL,
            ORDER_STATUS ENUM('PAID','WAITING PAYMENT','SHIPPED', 'CANCELLED')
        )ENGINE=INNODB;

CREATE TABLE IF NOT EXISTS `order_items`(
            ORDER_NUM INT NOT NULL,
            PRODUCT INT NOT NULL,
            QUANTITY INT(255) NOT NULL,
            UNIT_PRICE DECIMAL(7,2) NOT NULL,
            TOTAL_PRICE DECIMAL(7,2) NOT NULL,
            CONSTRAINT `ORDER_NUMBER_FK` FOREIGN KEY (ORDER_NUM) REFERENCES `orders`(ORDER_NUM),
            CONSTRAINT `ORDER_PRODUCT_FK` FOREIGN KEY (PRODUCT) REFERENCES `products`(PRODUCT_ID)
        )ENGINE=INNODB;

-- Original seed data (categories 1-3, 12 products), inserted only if missing.
INSERT INTO `product_category` (`CATEGORY_DESCRIPTION`)
    SELECT 'Beverages' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `product_category` WHERE `CATEGORY_DESCRIPTION` = 'Beverages');
INSERT INTO `product_category` (`CATEGORY_DESCRIPTION`)
    SELECT 'Desserts' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `product_category` WHERE `CATEGORY_DESCRIPTION` = 'Desserts');
INSERT INTO `product_category` (`CATEGORY_DESCRIPTION`)
    SELECT 'Specials' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `product_category` WHERE `CATEGORY_DESCRIPTION` = 'Specials');

SET @beverages = (SELECT `CATEGORY_ID` FROM `product_category` WHERE `CATEGORY_DESCRIPTION` = 'Beverages' ORDER BY `CATEGORY_ID` LIMIT 1);
SET @desserts  = (SELECT `CATEGORY_ID` FROM `product_category` WHERE `CATEGORY_DESCRIPTION` = 'Desserts'  ORDER BY `CATEGORY_ID` LIMIT 1);
SET @specials  = (SELECT `CATEGORY_ID` FROM `product_category` WHERE `CATEGORY_DESCRIPTION` = 'Specials'  ORDER BY `CATEGORY_ID` LIMIT 1);

-- INSERT IGNORE relies on the original UNIQUE(PRODUCT_NAME) to skip existing rows.
INSERT IGNORE INTO `products` (`PRODUCT_CATEGORY`, `PRODUCT_NAME`, `PRODUCT_IMG`, `PRODUCT_PRICE`) VALUES
	(@beverages, 'Fresh Juice', 'https://images.pexels.com/photos/338713/pexels-photo-338713.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 9.55),
	(@beverages, 'Wine', 'https://images.pexels.com/photos/2912108/pexels-photo-2912108.jpeg?auto=compress&cs=tinysrgb&w=1600', 25.00),
	(@beverages, 'Tea', 'https://images.pexels.com/photos/12823962/pexels-photo-12823962.jpeg?auto=compress&cs=tinysrgb&w=1600', 5.75),
	(@beverages, 'Coffee', 'https://images.pexels.com/photos/312418/pexels-photo-312418.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 4.31),
	(@desserts, 'Cakes', 'https://images.pexels.com/photos/1126359/pexels-photo-1126359.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 10.99),
	(@desserts, 'Pancakes', 'https://images.pexels.com/photos/376464/pexels-photo-376464.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 8.99),
	(@desserts, 'Churros ', 'https://images.pexels.com/photos/372851/pexels-photo-372851.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 10.00),
	(@desserts, 'Macharoons ', 'https://images.pexels.com/photos/239578/pexels-photo-239578.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 15.00),
	(@specials, 'Brown Coffee', 'https://images.pexels.com/photos/3020919/pexels-photo-3020919.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 8.99),
	(@specials, 'Easy to Go', 'https://images.pexels.com/photos/3031205/pexels-photo-3031205.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 12.35),
	(@specials, 'Pie', 'https://images.pexels.com/photos/162688/cheesecake-table-dessert-cream-162688.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 7.25),
	(@specials, 'Cookies', 'https://images.pexels.com/photos/2267872/pexels-photo-2267872.jpeg?auto=compress&cs=tinysrgb&w=1600', 4.25);

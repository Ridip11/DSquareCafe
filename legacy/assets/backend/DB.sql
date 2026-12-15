-- Create the dsquare database -------------------------------------------------------------
DROP DATABASE IF EXISTS `dsquare`;

CREATE DATABASE IF NOT EXISTS `dsquare`;

USE `dsquare`;

-- Create Parent Database tables ----------------------------------------------------------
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
            ORDER_REQUIRED_DATE TIMESTAMP,
            ORDER_SHIPPING_DATE TIMESTAMP,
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
        
-- Add Data ---------------------------------------------------------------------------------------------------------------
INSERT INTO `dsquare`.`product_category` (`CATEGORY_DESCRIPTION`) VALUES 
        ('Beverages'),
        ('Desserts'),
        ('Specials');
        
INSERT INTO `dsquare`.`products` (`PRODUCT_CATEGORY`, `PRODUCT_NAME`, `PRODUCT_IMG`, `PRODUCT_PRICE`) VALUES 
	(1, 'Fresh Juice', 'https://images.pexels.com/photos/338713/pexels-photo-338713.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 9.55),
	(1, 'Wine', 'https://images.pexels.com/photos/2912108/pexels-photo-2912108.jpeg?auto=compress&cs=tinysrgb&w=1600', 25.00),
	(1, 'Tea', 'https://images.pexels.com/photos/12823962/pexels-photo-12823962.jpeg?auto=compress&cs=tinysrgb&w=1600', 5.75),
	(1, 'Coffee', 'https://images.pexels.com/photos/312418/pexels-photo-312418.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 4.31),
	(2, 'Cakes', 'https://images.pexels.com/photos/1126359/pexels-photo-1126359.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 10.99),
	(2, 'Pancakes', 'https://images.pexels.com/photos/376464/pexels-photo-376464.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 8.99),
	(2, 'Churros ', 'https://images.pexels.com/photos/372851/pexels-photo-372851.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 10.00),
	(2, 'Macharoons ', 'https://images.pexels.com/photos/239578/pexels-photo-239578.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 15.00),
	(3, 'Brown Coffee', 'https://images.pexels.com/photos/3020919/pexels-photo-3020919.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 8.99),
	(3, 'Easy to Go', 'https://images.pexels.com/photos/3031205/pexels-photo-3031205.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 12.35),
	(3, 'Pie', 'https://images.pexels.com/photos/162688/cheesecake-table-dessert-cream-162688.jpeg?auto=compress&cs=tinysrgb&w=1260&h=750&dpr=1', 7.25),
	(3, 'Cookies', 'https://images.pexels.com/photos/2267872/pexels-photo-2267872.jpeg?auto=compress&cs=tinysrgb&w=1600', 4.25);
    
-- Query Data --------------------------------------------------------------------------------------------------------------
SELECT * FROM `dsquare`.`product_category`;

SELECT * FROM `dsquare`.`products`;
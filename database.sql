-- E-commerce Product Management System - Database Schema and Sample Data
-- Charset: utf8mb4, Engine: InnoDB

-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS `ecommerce_mt` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `ecommerce_mt`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Drop tables if exist (for idempotence in development)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admin_users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Admin users
CREATE TABLE `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_categories_slug` (`slug`),
  KEY `ix_categories_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `stock` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_products_slug` (`slug`),
  KEY `ix_products_category` (`category_id`),
  KEY `ix_products_active` (`is_active`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders
CREATE TABLE `orders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_name` VARCHAR(150) NOT NULL,
  `customer_email` VARCHAR(180) NOT NULL,
  `customer_phone` VARCHAR(40) NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `status` ENUM('pending','processing','shipped','delivered') NOT NULL DEFAULT 'pending',
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_orders_status` (`status`),
  KEY `ix_orders_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order items
CREATE TABLE `order_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_order_items_order` (`order_id`),
  KEY `ix_order_items_product` (`product_id`),
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data
INSERT INTO `categories` (`name`, `slug`, `is_active`) VALUES
('Electronics','electronics',1),
('Books','books',1),
('Apparel','apparel',1),
('Home & Kitchen','home-kitchen',1),
('Sports','sports',1);

INSERT INTO `products` (`category_id`, `name`, `slug`, `description`, `price`, `image`, `is_active`, `stock`) VALUES
(1,'Wireless Headphones','wireless-headphones','Bluetooth over-ear headphones',79.99,NULL,1,50),
(1,'Smartphone Stand','smartphone-stand','Adjustable aluminum stand',14.99,NULL,1,120),
(1,'USB-C Charger 65W','usb-c-charger-65w','Fast charging adapter',29.90,NULL,1,80),
(2,'Mystery Novel','mystery-novel','A thrilling mystery',9.99,NULL,1,200),
(2,'JavaScript Essentials','javascript-essentials','Learn modern JS',24.99,NULL,1,60),
(2,'Cookbook Basics','cookbook-basics','Simple recipes',19.50,NULL,1,70),
(3,'Cotton T-Shirt','cotton-tshirt','Unisex tee',12.00,NULL,1,150),
(3,'Hoodie Classic','hoodie-classic','Comfortable hoodie',35.00,NULL,1,90),
(3,'Jeans Slim Fit','jeans-slim-fit','Slim fit denim',45.00,NULL,1,75),
(4,'Nonstick Pan 10"','nonstick-pan-10in','Durable nonstick pan',22.99,NULL,1,110),
(4,'Electric Kettle','electric-kettle','1.7L quick boil',28.99,NULL,1,95),
(4,'Coffee Mug Set','coffee-mug-set','Set of 4 mugs',16.49,NULL,1,130),
(5,'Yoga Mat','yoga-mat','Non-slip yoga mat',21.00,NULL,1,85),
(5,'Dumbbell 10lb','dumbbell-10lb','Single neoprene dumbbell',12.99,NULL,1,140),
(5,'Water Bottle 1L','water-bottle-1l','BPA-free bottle',11.50,NULL,1,200),
(1,'Bluetooth Speaker','bluetooth-speaker','Portable speaker',34.99,NULL,1,100),
(2,'Science Fiction Book','science-fiction-book','Space adventure',13.49,NULL,1,90),
(3,'Sneakers','sneakers','Comfort running shoes',59.99,NULL,1,60),
(4,'Chef Knife','chef-knife','8-inch stainless steel',27.99,NULL,1,70),
(5,'Tennis Balls (3-pack)','tennis-balls-3-pack','Standard pressure balls',7.99,NULL,1,160);

-- Optional: Sample orders
INSERT INTO `orders` (`customer_name`,`customer_email`,`customer_phone`,`shipping_address`,`status`,`subtotal`,`discount_total`,`grand_total`) VALUES
('John Doe','john@example.com','+1234567890','123 Main St, City','processing',94.97,0.00,94.97),
('Jane Smith','jane@example.com',NULL,'456 Oak Ave, Town','pending',47.98,0.00,47.98);

INSERT INTO `order_items`(`order_id`,`product_id`,`product_name`,`unit_price`,`quantity`,`line_total`) VALUES
(1,1,'Wireless Headphones',79.99,1,79.99),
(1,2,'Smartphone Stand',14.99,1,14.99),
(2,10,'Nonstick Pan 10"',22.99,2,45.98);

-- Admin seed
-- For security, create admin via app on first login. You may uncomment below and replace the hash.
-- Password below is bcrypt for the string 'ChangeMe123!' (example); update in production.
INSERT INTO `admin_users`(`username`,`password_hash`,`is_active`) VALUES
('admin','$2y$10$CwTycUXWue0Thq9StjUM0uJ8nT3vT9uYtqYx5fG1eQxYjI5pG5G3C',1);

-- Note: Replace the above hash with one generated by PHP password_hash.



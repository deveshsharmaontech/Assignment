

SET NAMES utf8mb4;
SET time_zone = '+00:00';

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admin_users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT INTO `categories` (`name`, `slug`, `is_active`) VALUES
('Electronics','electronics',1),
('Books','books',1),
('Apparel','apparel',1),
('Home & Kitchen','home-kitchen',1),
('Sports','sports',1);

INSERT INTO `products` (`category_id`, `name`, `slug`, `description`, `price`, `image`, `is_active`, `stock`) VALUES
(1,'Wireless Headphones','wireless-headphones','Bluetooth over-ear headphones with noise cancellation',79.99,'headphones.jpg',1,50),
(1,'Smartphone Stand','smartphone-stand','Adjustable aluminum stand for phones and tablets',14.99,'phone-stand.jpg',1,120),
(1,'USB-C Charger 65W','usb-c-charger-65w','Fast charging adapter for laptops and phones',29.90,'usb-charger.jpg',1,80),
(2,'Mystery Novel','mystery-novel','A thrilling mystery novel by bestselling author',9.99,'mystery-book.jpg',1,200),
(2,'JavaScript Essentials','javascript-essentials','Learn modern JavaScript programming',24.99,'js-book.jpg',1,60),
(2,'Cookbook Basics','cookbook-basics','Simple recipes for everyday cooking',19.50,'cookbook.jpg',1,70),
(3,'Cotton T-Shirt','cotton-tshirt','Comfortable unisex cotton t-shirt',12.00,'tshirt.jpg',1,150),
(3,'Hoodie Classic','hoodie-classic','Warm and comfortable hoodie',35.00,'hoodie.jpg',1,90),
(3,'Jeans Slim Fit','jeans-slim-fit','Slim fit denim jeans for men and women',45.00,'jeans.jpg',1,75),
(4,'Nonstick Pan 10"','nonstick-pan-10in','Durable nonstick frying pan',22.99,'frying-pan.jpg',1,110),
(4,'Electric Kettle','electric-kettle','1.7L quick boil electric kettle',28.99,'kettle.jpg',1,95),
(4,'Coffee Mug Set','coffee-mug-set','Set of 4 ceramic coffee mugs',16.49,'mugs.jpg',1,130),
(5,'Yoga Mat','yoga-mat','Non-slip yoga mat for exercise',21.00,'yoga-mat.jpg',1,85),
(5,'Dumbbell 10lb','dumbbell-10lb','Single neoprene dumbbell for home gym',12.99,'dumbbell.jpg',1,140),
(5,'Water Bottle 1L','water-bottle-1l','BPA-free stainless steel water bottle',11.50,'water-bottle.jpg',1,200),
(1,'Bluetooth Speaker','bluetooth-speaker','Portable wireless speaker with great sound',34.99,'speaker.jpg',1,100),
(2,'Science Fiction Book','science-fiction-book','Epic space adventure novel',13.49,'scifi-book.jpg',1,90),
(3,'Sneakers','sneakers','Comfortable running shoes for all activities',59.99,'sneakers.jpg',1,60),
(4,'Chef Knife','chef-knife','8-inch stainless steel chef knife',27.99,'knife.jpg',1,70),
(5,'Tennis Balls (3-pack)','tennis-balls-3-pack','Standard pressure tennis balls',7.99,'tennis-balls.jpg',1,160);

INSERT INTO `orders` (`customer_name`,`customer_email`,`customer_phone`,`shipping_address`,`status`,`subtotal`,`discount_total`,`grand_total`) VALUES
('John Doe','john@example.com','+1234567890','123 Main St, City','processing',94.97,0.00,94.97),
('Jane Smith','jane@example.com',NULL,'456 Oak Ave, Town','pending',47.98,0.00,47.98);

INSERT INTO `order_items`(`order_id`,`product_id`,`product_name`,`unit_price`,`quantity`,`line_total`) VALUES
(1,1,'Wireless Headphones',79.99,1,79.99),
(1,2,'Smartphone Stand',14.99,1,14.99),
(2,10,'Nonstick Pan 10"',22.99,2,45.98);

INSERT INTO `admin_users`(`username`,`password_hash`,`is_active`) VALUES
('admin','$2y$12$fJnz8j11x3Y7w7EdufJx9OlaQArRL3/BpTbq1eKhnBEy0/2ZPFv3e',1);




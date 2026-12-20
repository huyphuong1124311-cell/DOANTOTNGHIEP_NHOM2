-- ============================================================
-- HAPA MART - SQL MỚI (MySQL / MariaDB - XAMPP)
-- Khớp với cấu trúc truy vấn trong file php(1).php người dùng gửi.
--
-- Cách dùng:
-- 1) Mở phpMyAdmin -> Import -> chọn file này.
-- 2) Script tạo database hapa_mart nếu chưa có.
-- 3) Script KHÔNG xóa database hoặc dữ liệu cũ.
--
-- Nếu đã có bảng cũ với cấu trúc khác, hãy sao lưu trước và
-- tạo database mới/rỗng để import file này.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `hapa_mart`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hapa_mart`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `email` VARCHAR(150) NOT NULL,
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `role` ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(180) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0,
  `stock` INT NOT NULL DEFAULT 0,
  `image` VARCHAR(500) DEFAULT '',
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `promotions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `value` INT UNSIGNED NOT NULL,
  `min_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_promotions_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `customer_email` VARCHAR(150) NOT NULL DEFAULT '',
  `address` VARCHAR(255) NOT NULL,
  `payment_method` ENUM('COD','QR') NOT NULL DEFAULT 'COD',
  `promo_code` VARCHAR(50) DEFAULT NULL,
  `subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
  `discount` INT UNSIGNED NOT NULL DEFAULT 0,
  `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `total` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_code` (`code`),
  KEY `idx_orders_user_id` (`user_id`),
  KEY `idx_orders_customer_email` (`customer_email`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(180) NOT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0,
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  `line_total` INT UNSIGNED GENERATED ALWAYS AS (`price` * `qty`) STORED,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order_id` (`order_id`),
  KEY `idx_order_items_product_id` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `user_name` VARCHAR(120) NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_product_id` (`product_id`),
  KEY `idx_reviews_user_id` (`user_id`),
  CONSTRAINT `fk_reviews_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `change_qty` INT NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stock_logs_product_id` (`product_id`),
  CONSTRAINT `fk_stock_logs_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_email` VARCHAR(150) NOT NULL,
  `sender` ENUM('customer','admin','bot') NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_user_email` (`user_email`),
  KEY `idx_chat_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DỮ LIỆU MẪU: 8 sản phẩm và 3 mã khuyến mãi.
-- ============================================================

INSERT INTO `products`
(`id`,`name`,`category`,`price`,`stock`,`image`,`description`) VALUES
(1,'Cải ngọt Đà Lạt (500g)','Rau củ',18000,80,'https://images.unsplash.com/photo-1576045057995-568f588f82fb?w=500','Cải ngọt tươi xanh thu hoạch trong ngày, đạt chuẩn VietGAP.'),
(2,'Cà chua bi (500g)','Rau củ',25000,65,'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=500','Cà chua bi đỏ mọng, ngọt thanh, thích hợp ăn salad hoặc nấu canh.'),
(3,'Thịt ba rọi heo sạch (500g)','Thực phẩm tươi',72000,40,'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?w=500','Thịt heo mát truy xuất nguồn gốc, tỷ lệ nạc mỡ cân đối.'),
(4,'Cá hồi Nauy fillet (300g)','Thực phẩm tươi',145000,12,'https://images.unsplash.com/photo-1519708227418-c8fd9a32b7a2?w=500','Cá hồi tươi béo ngậy, giàu Omega-3.'),
(5,'Nước cam ép nguyên chất (1L)','Đồ uống',42000,50,'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=500','Nước cam ép không đường hóa học, giữ trọn vị tự nhiên.'),
(6,'Trà xanh đóng chai (Lốc 6)','Đồ uống',54000,90,'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=500','Trà xanh thanh mát giúp giải nhiệt ngày nắng.'),
(7,'Gạo ST25 thơm đặc sản (5kg)','Đồ khô',185000,30,'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=500','Hạt gạo dài, cơm dẻo thơm ngon đặc trưng.'),
(8,'Mì tôm chua cay (Thùng 30 gói)','Đồ khô',118000,8,'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?w=500','Mì ăn liền vị chua cay đậm đà, tiện lợi.')
ON DUPLICATE KEY UPDATE
  `name`=VALUES(`name`), `category`=VALUES(`category`),
  `price`=VALUES(`price`), `image`=VALUES(`image`),
  `description`=VALUES(`description`);

INSERT INTO `promotions`
(`id`,`code`,`title`,`type`,`value`,`min_order`,`description`,`active`) VALUES
(1,'HAPA10','Giảm 10% đơn từ 100.000đ','percent',10,100000,'Áp dụng cho tất cả sản phẩm tại HAPA MART.',1),
(2,'GIAM30K','Giảm ngay 30.000đ','fixed',30000,200000,'Áp dụng cho đơn hàng từ 200.000đ trở lên.',1),
(3,'FREESHIP','Hỗ trợ 15.000đ phí giao hàng','fixed',15000,80000,'Áp dụng cho đơn từ 80.000đ.',1)
ON DUPLICATE KEY UPDATE
  `title`=VALUES(`title`), `type`=VALUES(`type`),
  `value`=VALUES(`value`), `min_order`=VALUES(`min_order`),
  `description`=VALUES(`description`), `active`=VALUES(`active`);

SET FOREIGN_KEY_CHECKS = 1;

-- Chú ý cho bước sửa PHP tiếp theo:
-- * API hiện đang INSERT chat sender='user', nhưng ENUM chỉ cho phép
--   customer/admin/bot. Cần đổi 'user' thành 'customer' trong php(1).php.
-- * API hiện map payment_method thành 'COD' hoặc 'QR'; SQL này đã
--   chấp nhận đúng hai giá trị đó.
-- * Tài khoản admin chưa được tạo. Cần tạo bằng password_hash() trong PHP.

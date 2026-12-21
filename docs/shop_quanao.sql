-- =====================================================
-- CSDL WEB BÁN QUẦN ÁO - dùng cho XAMPP (MySQL / MariaDB)
-- Cách import: phpMyAdmin -> Import -> chọn file này -> Go
-- =====================================================

CREATE DATABASE IF NOT EXISTS `shop_quanao`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `shop_quanao`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- 1. Người dùng (khách hàng + admin)
-- -----------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 2. Danh mục (hỗ trợ danh mục cha - con)
-- -----------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `description` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`)
    REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 3. Sản phẩm
-- -----------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(12,0) NOT NULL,
  `sale_price` DECIMAL(12,0) DEFAULT NULL,
  `thumbnail` VARCHAR(255) DEFAULT NULL,
  `gender` ENUM('nam','nu','unisex') NOT NULL DEFAULT 'unisex',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. Ảnh sản phẩm
-- -----------------------------------------------------
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_images_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. Biến thể (size + màu + tồn kho)
-- -----------------------------------------------------
CREATE TABLE `product_variants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `size` VARCHAR(10) NOT NULL,
  `color` VARCHAR(30) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_variant` (`product_id`,`size`,`color`),
  CONSTRAINT `fk_variants_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 6. Giỏ hàng
-- -----------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `variant_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart` (`user_id`,`variant_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_variant` FOREIGN KEY (`variant_id`)
    REFERENCES `product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7. Mã giảm giá
-- -----------------------------------------------------
CREATE TABLE `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(12,0) NOT NULL,
  `min_order` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `usage_limit` INT DEFAULT NULL,
  `used_count` INT NOT NULL DEFAULT 0,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupon_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 8. Đơn hàng
-- -----------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `receiver_name` VARCHAR(100) NOT NULL,
  `receiver_phone` VARCHAR(20) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `coupon_id` INT UNSIGNED DEFAULT NULL,
  `subtotal` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `discount` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `shipping_fee` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `total` DECIMAL(12,0) NOT NULL DEFAULT 0,
  `payment_method` ENUM('cod','bank','momo','vnpay') NOT NULL DEFAULT 'cod',
  `payment_status` ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `status` ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_code` (`order_code`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_coupon` FOREIGN KEY (`coupon_id`)
    REFERENCES `coupons` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 9. Chi tiết đơn hàng
-- -----------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `variant_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `size` VARCHAR(10) NOT NULL,
  `color` VARCHAR(30) NOT NULL,
  `price` DECIMAL(12,0) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_variant` FOREIGN KEY (`variant_id`)
    REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 10. Đánh giá sản phẩm
-- -----------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT NOT NULL,
  `comment` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================

-- Mật khẩu của cả 2 tài khoản mẫu là: password
-- (hash bcrypt - dùng được với password_verify() của PHP)
INSERT INTO `users` (`full_name`,`email`,`password`,`phone`,`address`,`role`) VALUES
('Quản trị viên','admin@shop.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','0900000001','TP. Hồ Chí Minh','admin'),
('Nguyễn Văn An','an@gmail.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','0912345678','123 Lê Lợi, Quận 1, TP. HCM','customer'),
('Trần Thị Bình','binh@gmail.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','0987654321','45 Nguyễn Trãi, Quận 5, TP. HCM','customer');

INSERT INTO `categories` (`id`,`parent_id`,`name`,`slug`,`description`) VALUES
(1,NULL,'Áo','ao','Các loại áo thời trang'),
(2,NULL,'Quần','quan','Các loại quần thời trang'),
(3,NULL,'Váy & Đầm','vay-dam','Váy và đầm nữ'),
(4,NULL,'Phụ kiện','phu-kien','Nón, thắt lưng, túi...'),
(5,1,'Áo thun','ao-thun','Áo thun cotton thoải mái'),
(6,1,'Áo sơ mi','ao-so-mi','Sơ mi công sở và dạo phố'),
(7,1,'Áo khoác','ao-khoac','Áo khoác, hoodie, jacket'),
(8,2,'Quần jean','quan-jean','Quần jean nam nữ'),
(9,2,'Quần short','quan-short','Quần short mùa hè'),
(10,2,'Quần tây','quan-tay','Quần tây công sở');

INSERT INTO `products` (`id`,`category_id`,`name`,`slug`,`description`,`price`,`sale_price`,`thumbnail`,`gender`,`is_featured`) VALUES
(1,5,'Áo thun cotton basic','ao-thun-cotton-basic','Áo thun cotton 100%, form regular, thấm hút mồ hôi tốt.',199000,149000,'images/ao-thun-basic.jpg','unisex',1),
(2,5,'Áo thun oversize in hình','ao-thun-oversize-in-hinh','Áo thun form rộng phong cách streetwear.',249000,NULL,'images/ao-thun-oversize.jpg','unisex',1),
(3,6,'Áo sơ mi trắng công sở','ao-so-mi-trang-cong-so','Sơ mi trắng chất liệu cotton lụa, ít nhăn.',329000,279000,'images/so-mi-trang.jpg','nam',1),
(4,6,'Áo sơ mi kẻ sọc nữ','ao-so-mi-ke-soc-nu','Sơ mi kẻ sọc dáng rộng trẻ trung.',299000,NULL,'images/so-mi-ke-soc.jpg','nu',0),
(5,7,'Áo hoodie nỉ bông','ao-hoodie-ni-bong','Hoodie nỉ bông dày dặn, giữ ấm tốt.',399000,349000,'images/hoodie.jpg','unisex',1),
(6,7,'Áo khoác dù chống nắng','ao-khoac-du-chong-nang','Áo khoác dù nhẹ, chống tia UV.',289000,NULL,'images/khoac-du.jpg','unisex',0),
(7,8,'Quần jean slimfit xanh đậm','quan-jean-slimfit-xanh-dam','Jean co giãn nhẹ, form slimfit.',459000,399000,'images/jean-slimfit.jpg','nam',1),
(8,8,'Quần jean ống rộng nữ','quan-jean-ong-rong-nu','Jean ống rộng lưng cao tôn dáng.',439000,NULL,'images/jean-ong-rong.jpg','nu',1),
(9,9,'Quần short kaki','quan-short-kaki','Short kaki thoáng mát cho mùa hè.',229000,189000,'images/short-kaki.jpg','nam',0),
(10,10,'Quần tây âu đen','quan-tay-au-den','Quần tây form đứng, vải ít nhăn.',419000,NULL,'images/quan-tay-den.jpg','nam',0),
(11,3,'Đầm hoa nhí dáng xòe','dam-hoa-nhi-dang-xoe','Đầm hoa nhí nhẹ nhàng, phù hợp đi chơi.',389000,329000,'images/dam-hoa-nhi.jpg','nu',1),
(12,4,'Nón lưỡi trai thêu logo','non-luoi-trai-theu-logo','Nón lưỡi trai cotton, khóa điều chỉnh.',129000,NULL,'images/non-luoi-trai.jpg','unisex',0);

INSERT INTO `product_images` (`product_id`,`image_url`,`sort_order`)
SELECT `id`, `thumbnail`, 0 FROM `products`;

-- Tạo biến thể: mỗi sản phẩm có size S/M/L/XL x màu Đen/Trắng (tồn kho 20)
INSERT INTO `product_variants` (`product_id`,`size`,`color`,`stock`)
SELECT p.id, s.size, c.color, 20
FROM `products` p
CROSS JOIN (SELECT 'S' AS size UNION SELECT 'M' UNION SELECT 'L' UNION SELECT 'XL') s
CROSS JOIN (SELECT 'Đen' AS color UNION SELECT 'Trắng') c;

INSERT INTO `coupons` (`code`,`discount_type`,`discount_value`,`min_order`,`usage_limit`,`start_date`,`end_date`) VALUES
('WELCOME10','percent',10,200000,100,'2026-01-01','2026-12-31'),
('GIAM50K','fixed',50000,500000,50,'2026-01-01','2026-12-31');

-- Đơn hàng mẫu
INSERT INTO `orders` (`id`,`order_code`,`user_id`,`receiver_name`,`receiver_phone`,`shipping_address`,`subtotal`,`discount`,`shipping_fee`,`total`,`payment_method`,`payment_status`,`status`) VALUES
(1,'DH0001',2,'Nguyễn Văn An','0912345678','123 Lê Lợi, Quận 1, TP. HCM',548000,0,30000,578000,'cod','unpaid','pending'),
(2,'DH0002',3,'Trần Thị Bình','0987654321','45 Nguyễn Trãi, Quận 5, TP. HCM',329000,32900,0,296100,'bank','paid','completed');

UPDATE `orders` SET `coupon_id` = (SELECT id FROM coupons WHERE code='WELCOME10') WHERE id = 2;

INSERT INTO `order_items` (`order_id`,`variant_id`,`product_name`,`size`,`color`,`price`,`quantity`) VALUES
(1,(SELECT id FROM product_variants WHERE product_id=1 AND size='M' AND color='Đen'),'Áo thun cotton basic','M','Đen',149000,1),
(1,(SELECT id FROM product_variants WHERE product_id=7 AND size='L' AND color='Đen'),'Quần jean slimfit xanh đậm','L','Đen',399000,1),
(2,(SELECT id FROM product_variants WHERE product_id=11 AND size='S' AND color='Trắng'),'Đầm hoa nhí dáng xòe','S','Trắng',329000,1);

INSERT INTO `reviews` (`product_id`,`user_id`,`rating`,`comment`) VALUES
(1,2,5,'Vải mềm, mặc rất thoải mái!'),
(11,3,4,'Đầm đẹp, giao hàng nhanh.'),
(7,2,5,'Form chuẩn, co giãn tốt.');

-- =====================================================
-- VIEW TIỆN ÍCH: danh sách sản phẩm kèm giá bán và tồn kho
-- =====================================================
CREATE OR REPLACE VIEW `v_products` AS
SELECT
  p.id, p.name, p.slug, c.name AS category_name,
  p.price, p.sale_price,
  COALESCE(p.sale_price, p.price) AS final_price,
  p.thumbnail, p.gender, p.is_featured,
  COALESCE(SUM(v.stock),0) AS total_stock
FROM products p
JOIN categories c ON c.id = p.category_id
LEFT JOIN product_variants v ON v.product_id = p.id
WHERE p.is_active = 1 AND p.deleted_at IS NULL AND c.deleted_at IS NULL
GROUP BY p.id;


-- =====================================================
-- BỔ SUNG BẢNG THƯƠNG HIỆU (brands) + products.brand_id
-- Chạy file này 1 lần trên database shop_quanao đã có sẵn
-- =====================================================
USE `shop_quanao`;

CREATE TABLE IF NOT EXISTS `brands` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `description` TEXT,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_brands_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `brand_id` INT UNSIGNED NULL AFTER `category_id`;
ALTER TABLE `products` DROP FOREIGN KEY IF EXISTS `fk_products_brand`;
ALTER TABLE `products` ADD CONSTRAINT `fk_products_brand`
  FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL;

INSERT IGNORE INTO `brands` (`id`,`name`,`slug`,`logo`,`description`) VALUES
(1,'Urban Basic','urban-basic','images/brands/urban-basic.png','Thời trang basic tối giản, dễ phối đồ.'),
(2,'Street Wear','street-wear','images/brands/street-wear.png','Phong cách đường phố năng động.'),
(3,'Classic Man','classic-man','images/brands/classic-man.png','Thời trang nam lịch lãm, công sở.'),
(4,'Lady Style','lady-style','images/brands/lady-style.png','Thời trang nữ nhẹ nhàng, thanh lịch.'),
(5,'Active Gear','active-gear','images/brands/active-gear.png','Đồ thể thao và hoạt động ngoài trời.');

-- Gán thương hiệu mẫu cho các sản phẩm chưa có thương hiệu
UPDATE `products` SET `brand_id` = ((`id` - 1) % 5) + 1 WHERE `brand_id` IS NULL;

-- =====================================================
-- BỔ SUNG SOFT DELETE (deleted_at) CHO categories, brands, products
-- Chạy đoạn này nếu database shop_quanao đã có sẵn
-- =====================================================
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `deleted_at` TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE `brands` ADD COLUMN IF NOT EXISTS `deleted_at` TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `deleted_at` TIMESTAMP NULL DEFAULT NULL;


-- =====================================================
-- BỔ SUNG THANH TOÁN ONLINE (MoMo, OCB, PayPal) + BẢNG payment_transactions
-- Chạy đoạn này nếu database shop_quanao đã có sẵn
-- =====================================================
ALTER TABLE `orders`
  MODIFY COLUMN `payment_method` ENUM('cod','bank','momo','vnpay','ocb','paypal') NOT NULL DEFAULT 'cod',
  MODIFY COLUMN `payment_status` ENUM('unpaid','pending','paid','failed','refunded') NOT NULL DEFAULT 'unpaid';

ALTER TABLE `orders`
  ADD COLUMN IF NOT EXISTS `paid_at` TIMESTAMP NULL DEFAULT NULL AFTER `payment_status`;

CREATE TABLE IF NOT EXISTS `payment_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `gateway` VARCHAR(30) NOT NULL,
  `transaction_code` VARCHAR(100) NOT NULL,
  `gateway_transaction_id` VARCHAR(120) DEFAULT NULL,
  `amount` DECIMAL(12,0) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'VND',
  `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
  `payment_url` TEXT DEFAULT NULL,
  `qr_url` TEXT DEFAULT NULL,
  `raw_request` JSON DEFAULT NULL,
  `raw_response` JSON DEFAULT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_transaction_code` (`transaction_code`),
  KEY `idx_payment_order_id` (`order_id`),
  KEY `idx_payment_gateway_tx` (`gateway_transaction_id`),
  CONSTRAINT `fk_payment_transactions_order` FOREIGN KEY (`order_id`)
    REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

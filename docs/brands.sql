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

-- MAZOOQ Tea — Hostinger Schema Patch (adds v2/v3 runtime columns & tables safely)
ALTER TABLE `products`
  ADD COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'published' AFTER `is_active`,
  ADD COLUMN `is_bestseller` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_featured`;

ALTER TABLE `orders`
  ADD COLUMN `coupon_code` VARCHAR(40) NULL AFTER `referral_code_used`,
  ADD COLUMN `payment_screenshot` VARCHAR(255) NULL AFTER `payment_status`,
  ADD COLUMN `payment_utr` VARCHAR(100) NULL AFTER `payment_screenshot`,
  ADD COLUMN `internal_notes` TEXT NULL AFTER `notes`,
  MODIFY COLUMN `payment_method` ENUM('razorpay','cod','upi_qr') NOT NULL DEFAULT 'razorpay';

ALTER TABLE `product_reviews`
  ADD COLUMN `is_approved` TINYINT(1) NOT NULL DEFAULT 1 AFTER `comment`;

CREATE TABLE IF NOT EXISTS `customer_notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `type` VARCHAR(40) NOT NULL DEFAULT 'info',
  `title` VARCHAR(180) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cn_cust` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `salesman_id` INT NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) NULL,
  `created_by` VARCHAR(80) NOT NULL DEFAULT 'Admin',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pn_sales` (`salesman_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `partner_biometrics` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `salesman_id` INT NOT NULL,
  `credential_id` VARCHAR(255) NOT NULL UNIQUE,
  `device_label` VARCHAR(120) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pb_sales` (`salesman_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

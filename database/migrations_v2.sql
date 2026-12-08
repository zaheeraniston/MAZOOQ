-- MAZOOQ Tea - PRD v2 Database Migration
USE `mazooq_tea`;

CREATE TABLE IF NOT EXISTS `wishlists` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NULL,
  `session_id` VARCHAR(100) NULL,
  `product_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_wish_prod` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(40) NOT NULL UNIQUE,
  `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` DECIMAL(10,2) NOT NULL DEFAULT 10.00,
  `min_order_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` DECIMAL(10,2) NOT NULL DEFAULT 500.00,
  `usage_limit` INT NOT NULL DEFAULT 100,
  `used_count` INT NOT NULL DEFAULT 0,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `order_status_history` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `status` VARCHAR(40) NOT NULL,
  `note` VARCHAR(255) NULL,
  `created_by` VARCHAR(100) DEFAULT 'System',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_osh_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(160) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) NULL,
  `subject` VARCHAR(180) NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('new','replied','closed') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `website_content` (
  `section_key` VARCHAR(80) PRIMARY KEY,
  `title` VARCHAR(255) NULL,
  `subtitle` VARCHAR(255) NULL,
  `body` TEXT NULL,
  `cta_text` VARCHAR(80) NULL,
  `cta_link` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `type` VARCHAR(40) NOT NULL DEFAULT 'info',
  `title` VARCHAR(180) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `actor_type` VARCHAR(30) NOT NULL,
  `actor_id` INT NULL,
  `actor_name` VARCHAR(120) NULL,
  `action` VARCHAR(120) NOT NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(60) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `identifier` VARCHAR(160) NOT NULL,
  `ip_address` VARCHAR(60) NOT NULL,
  `attempts` INT NOT NULL DEFAULT 0,
  `locked_until` DATETIME NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_ident_ip` (`identifier`, `ip_address`)
) ENGINE=InnoDB;

-- Seed initial coupons
INSERT IGNORE INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `usage_limit`, `is_active`) VALUES
('ASSAM10', 'percent', 10.00, 400.00, 200.00, 500, 1),
('WELCOME50', 'fixed', 50.00, 300.00, 50.00, 500, 1);

-- Seed CMS Website Content
INSERT IGNORE INTO `website_content` (`section_key`, `title`, `subtitle`, `body`, `cta_text`, `cta_link`) VALUES
('hero', 'Pure Assam. Naturally Extraordinary.', 'Upper Assam Tea Heritage', 'Experience the richness of Assam tea, carefully selected from heritage gardens to bring warmth, aroma, and happiness to every cup.', 'Shop Tea', 'shop.php'),
('brand_story', 'From the heart of Assam to your everyday cup.', 'Our Tea Craftsmanship', 'Every batch of MAZOOQ Tea begins in the misty mornings of Upper Assam, where second-flush leaves are hand-selected, expertly withered, and sealed fresh to preserve their bold malty character.', 'Discover MAZOOQ', 'about.php'),
('announcement', 'Complimentary pan-India shipping on orders above ₹999 • Authentic Upper Assam Blends', '', '', '', '');

-- Seed initial notifications
INSERT IGNORE INTO `notifications` (`id`, `type`, `title`, `message`, `link`, `is_read`) VALUES
(1, 'order', 'New Order #MZ1004', 'Priya Sharma placed a COD order for ₹540.00', 'admin/orders.php?view=4', 0),
(2, 'kyc', 'KYC Verification Pending', 'Fahad Gogoi submitted PAN/Aadhaar KYC for review', 'admin/salesmen.php', 0),
(3, 'stock', 'Low Stock Alert', 'MAZOOQ Gold Blend Tea (1 kg) has 18 packs remaining', 'admin/inventory.php', 0);

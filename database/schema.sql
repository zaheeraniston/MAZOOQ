-- MAZOOQ Tea Integrated E-Commerce & Business Management System
-- Database Schema & Seed Data

CREATE DATABASE IF NOT EXISTS `mazooq_tea` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `mazooq_tea`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `product_reviews`;
DROP TABLE IF EXISTS `withdrawal_requests`;
DROP TABLE IF EXISTS `wallet_transactions`;
DROP TABLE IF EXISTS `commissions`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `shipping_rates`;
DROP TABLE IF EXISTS `inventory_transactions`;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `customer_addresses`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `salesmen`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `settings`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(50) NOT NULL DEFAULT 'Super Admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `salesmen` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `salesman_code` VARCHAR(30) NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL UNIQUE,
  `email` VARCHAR(160) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `referral_code` VARCHAR(30) NOT NULL UNIQUE,
  `commission_pct` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `kyc_status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `kyc_doc_type` VARCHAR(50) NULL,
  `kyc_doc_number` VARCHAR(80) NULL,
  `kyc_doc_file` VARCHAR(255) NULL,
  `kyc_remarks` VARCHAR(255) NULL,
  `bank_name` VARCHAR(120) NULL,
  `bank_account_no` VARCHAR(60) NULL,
  `bank_ifsc` VARCHAR(30) NULL,
  `wallet_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `pending_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_sales` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL UNIQUE,
  `email` VARCHAR(160) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `referred_by_salesman_id` INT NULL,
  `referral_code_used` VARCHAR(30) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cust_salesman` FOREIGN KEY (`referred_by_salesman_id`) REFERENCES `salesmen`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `customer_addresses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `label` VARCHAR(50) NOT NULL DEFAULT 'Home',
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address_line1` VARCHAR(255) NOT NULL,
  `address_line2` VARCHAR(255) NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(12) NOT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT `fk_addr_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `description` VARCHAR(255) NULL,
  `image` VARCHAR(255) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `name` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(200) NOT NULL UNIQUE,
  `short_desc` VARCHAR(280) NOT NULL,
  `description` TEXT NOT NULL,
  `origin` VARCHAR(120) NOT NULL DEFAULT 'Upper Assam & Nilgiri',
  `shelf_life` VARCHAR(60) NOT NULL DEFAULT '12 Months',
  `storage_info` VARCHAR(120) NOT NULL DEFAULT 'Cool & Dry Place',
  `ingredients` VARCHAR(255) NOT NULL DEFAULT '100% Pure Assam & Nilgiri Tea Leaves',
  `hsn_code` VARCHAR(20) NOT NULL DEFAULT '0902',
  `gst_pct` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `badge` VARCHAR(50) NULL,
  `image` VARCHAR(255) NOT NULL,
  `rating` DECIMAL(3,1) NOT NULL DEFAULT 4.8,
  `review_count` INT NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE `product_variants` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `weight_label` VARCHAR(30) NOT NULL,
  `weight_grams` INT NOT NULL,
  `sku` VARCHAR(60) NOT NULL UNIQUE,
  `price` DECIMAL(10,2) NOT NULL,
  `mrp` DECIMAL(10,2) NOT NULL,
  `stock_qty` INT NOT NULL DEFAULT 0,
  `low_stock_threshold` INT NOT NULL DEFAULT 20,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT `fk_var_prod` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `inventory_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `variant_id` INT NOT NULL,
  `type` ENUM('stock_in','order_deduct','order_restore','adjustment') NOT NULL,
  `qty_change` INT NOT NULL,
  `balance_after` INT NOT NULL,
  `reference_type` VARCHAR(50) NULL,
  `reference_id` INT NULL,
  `note` VARCHAR(255) NULL,
  `created_by` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_inv_var` FOREIGN KEY (`variant_id`) REFERENCES `product_variants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `shipping_rates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `state_name` VARCHAR(100) NOT NULL UNIQUE,
  `base_rate` DECIMAL(8,2) NOT NULL DEFAULT 50.00,
  `per_kg_rate` DECIMAL(8,2) NOT NULL DEFAULT 30.00,
  `est_days` VARCHAR(30) NOT NULL DEFAULT '3-5 Days',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(30) NOT NULL UNIQUE,
  `invoice_number` VARCHAR(40) NOT NULL UNIQUE,
  `customer_id` INT NULL,
  `salesman_id` INT NULL,
  `referral_code_used` VARCHAR(30) NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `customer_email` VARCHAR(160) NULL,
  `shipping_address` TEXT NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_state` VARCHAR(100) NOT NULL,
  `shipping_pincode` VARCHAR(12) NOT NULL,
  `total_weight_grams` INT NOT NULL DEFAULT 0,
  `subtotal` DECIMAL(12,2) NOT NULL,
  `taxable_amount` DECIMAL(12,2) NOT NULL,
  `cgst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_gst` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `shipping_charge` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `payment_method` ENUM('razorpay','cod') NOT NULL DEFAULT 'razorpay',
  `payment_status` ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `razorpay_order_id` VARCHAR(100) NULL,
  `razorpay_payment_id` VARCHAR(100) NULL,
  `order_status` ENUM('pending','processing','ready_to_ship','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  `courier_name` VARCHAR(80) NULL,
  `tracking_number` VARCHAR(100) NULL,
  `shipped_at` DATETIME NULL,
  `delivered_at` DATETIME NULL,
  `notes` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ord_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ord_sales` FOREIGN KEY (`salesman_id`) REFERENCES `salesmen`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NULL,
  `variant_id` INT NULL,
  `product_name` VARCHAR(180) NOT NULL,
  `weight_label` VARCHAR(30) NOT NULL,
  `hsn_code` VARCHAR(20) NOT NULL DEFAULT '0902',
  `qty` INT NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `gst_pct` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `gst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(12,2) NOT NULL,
  CONSTRAINT `fk_item_ord` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `commissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `salesman_id` INT NOT NULL,
  `order_id` INT NOT NULL,
  `order_number` VARCHAR(30) NOT NULL,
  `order_amount` DECIMAL(12,2) NOT NULL,
  `commission_pct` DECIMAL(5,2) NOT NULL,
  `commission_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending','approved','reversed') NOT NULL DEFAULT 'pending',
  `note` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `released_at` DATETIME NULL,
  CONSTRAINT `fk_comm_sales` FOREIGN KEY (`salesman_id`) REFERENCES `salesmen`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comm_ord` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `wallet_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `salesman_id` INT NOT NULL,
  `type` ENUM('credit','withdrawal','reversal') NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `balance_after` DECIMAL(12,2) NOT NULL,
  `reference_type` VARCHAR(50) NULL,
  `reference_id` INT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_wal_sales` FOREIGN KEY (`salesman_id`) REFERENCES `salesmen`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `withdrawal_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `salesman_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `bank_name` VARCHAR(120) NOT NULL,
  `bank_account_no` VARCHAR(60) NOT NULL,
  `bank_ifsc` VARCHAR(30) NOT NULL,
  `status` ENUM('pending','approved','paid','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` VARCHAR(255) NULL,
  `transaction_ref` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `processed_at` DATETIME NULL,
  CONSTRAINT `fk_with_sales` FOREIGN KEY (`salesman_id`) REFERENCES `salesmen`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `product_reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `rating` TINYINT NOT NULL DEFAULT 5,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rev_prod` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('store_name', 'MAZOOQ Tea'),
('store_tagline', 'Taste the smile.'),
('store_email', 'support@mazooqtea.com'),
('store_phone', '+91 98640 11223'),
('store_address', 'Tea Estate Plaza, GS Road, Guwahati, Assam - 781005'),
('store_state', 'Assam'),
('store_gstin', '18AABCM4921K1Z5'),
('default_commission_pct', '5.00'),
('min_withdrawal_amount', '500.00'),
('free_shipping_above', '999.00'),
('razorpay_mode', 'test'),
('razorpay_key_id', 'rzp_test_MAZOOQ123456'),
('razorpay_key_secret', 'test_secret_mazooq'),
('courier_provider', 'Delhivery'),
('delhivery_api_token', ''),
('indiapost_api_key', ''),
('show_top_salesman_popup', '1');

-- Admin account: admin@mazooq.in / admin123
INSERT INTO `admins` (`name`, `email`, `password_hash`, `role`) VALUES
('Raja Baruah', 'admin@mazooq.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super Admin');

-- Salesmen (password for all demo salesmen: partner123)
INSERT INTO `salesmen` (`salesman_code`, `name`, `phone`, `email`, `password_hash`, `referral_code`, `commission_pct`, `kyc_status`, `kyc_doc_type`, `kyc_doc_number`, `bank_name`, `bank_account_no`, `bank_ifsc`, `wallet_balance`, `pending_balance`, `total_withdrawn`, `total_sales`, `is_active`) VALUES
('MZP1001', 'Salman Khan', '9864022111', 'salman@mazooq.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SALMAN5', 5.00, 'approved', 'PAN Card', 'ABCPS1234F', 'State Bank of India', '38910021456', 'SBIN0001234', 4860.00, 1450.00, 12500.00, 246800.00, 1),
('MZP1002', 'Afzal Momin', '9864022112', 'afzal@mazooq.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'AFZAL5', 5.00, 'approved', 'Aadhaar Card', 'XXXX-XXXX-8821', 'HDFC Bank', '501002938471', 'HDFC0000412', 3240.00, 820.00, 6000.00, 192500.00, 1),
('MZP1003', 'Rameez Hazarika', '9864022113', 'rameez@mazooq.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'RAMEEZ5', 6.00, 'approved', 'PAN Card', 'BCPHR8821K', 'Axis Bank', '918010044210', 'UTIB0000319', 8450.00, 620.00, 4500.00, 156000.00, 1),
('MZP1004', 'Fahad Gogoi', '9864022114', 'fahad@mazooq.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'FAHAD5', 5.00, 'pending', 'Aadhaar Card', 'XXXX-XXXX-4510', 'Punjab National Bank', '019200102938', 'PUNB0019200', 0.00, 0.00, 0.00, 0.00, 1);

-- Customers (password: customer123)
INSERT INTO `customers` (`name`, `phone`, `email`, `password_hash`, `referred_by_salesman_id`, `referral_code_used`) VALUES
('Rahul Kalita', '9864055101', 'rahul.kalita@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'SALMAN5'),
('Fathima Begum', '9864055102', 'fathima.b@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'AFZAL5'),
('Vivek Nair', '9447055821', 'vivek.nair@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'SALMAN5'),
('Priya Sharma', '9811044321', 'priya.sharma@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'RAMEEZ5');

INSERT INTO `customer_addresses` (`customer_id`, `label`, `full_name`, `phone`, `address_line1`, `address_line2`, `city`, `state`, `pincode`, `is_default`) VALUES
(1, 'Home', 'Rahul Kalita', '9864055101', 'House 14, Zoo Road Tiniali', 'Near Ganesh Mandir', 'Guwahati', 'Assam', '781024', 1),
(2, 'Home', 'Fathima Begum', '9864055102', '22/A, MG Road', 'Panbazar', 'Guwahati', 'Assam', '781001', 1),
(3, 'Home', 'Vivek Nair', '9447055821', 'B-204, Green Valley Apartments', 'Kakkanad', 'Ernakulam', 'Kerala', '682030', 1),
(4, 'Office', 'Priya Sharma', '9811044321', 'Plot 88, Sector 18', 'Connaught Enclave', 'New Delhi', 'Delhi', '110001', 1);

-- Categories
INSERT INTO `categories` (`name`, `slug`, `description`, `image`, `sort_order`, `is_active`) VALUES
('Dust Tea', 'dust-tea', 'Fine-grained Assam dust tea for an instant, bold, kadak cup.', 'assets/images/cat-dust.svg', 1, 1),
('Strong CTC Blends', 'strong-ctc-blends', 'Rich malty Assam CTC granules crafted for everyday milky chai.', 'assets/images/cat-ctc.svg', 2, 1),
('Premium Leaf Tea', 'premium-leaf-tea', 'Hand-picked whole & orthodox Upper Assam leaves with floral aroma.', 'assets/images/cat-leaf.svg', 3, 1),
('Special Family Blends', 'special-family-blends', 'Balanced aroma and strength loved across Indian households.', 'assets/images/cat-family.svg', 4, 1),
('Iced & Masala Tea', 'iced-masala-tea', 'Aromatic spiced chai & refreshing lemon iced tea mixes.', 'assets/images/cat-iced.svg', 5, 1);

-- Products
INSERT INTO `products` (`category_id`, `name`, `slug`, `short_desc`, `description`, `origin`, `shelf_life`, `storage_info`, `ingredients`, `hsn_code`, `gst_pct`, `badge`, `image`, `rating`, `review_count`, `is_featured`) VALUES
(1, 'MAZOOQ Premium Dust Tea', 'mazooq-premium-dust-tea', 'A perfect blend for a strong and refreshing cup of tea. Rich aroma, bold taste and consistent quality in every brew.', 'Our Premium Dust Tea is carefully sourced from the lush gardens of Upper Assam and Nilgiri, blended to deliver a strong, flavorful and refreshing cup every time. Ideal for daily use at home, office or commercial tea stalls.', 'Upper Assam & Nilgiri', '12 Months', 'Cool & Dry Place', '100% Pure Assam & Nilgiri Dust Tea Leaves', '0902', 5.00, 'Best Seller', 'assets/images/prod-dust.svg', 4.9, 426, 1),
(2, 'MAZOOQ Classic Strong CTC', 'mazooq-classic-strong-ctc', 'A bold and full-bodied Assam CTC tea for a rich, everyday kadak chai.', 'Handcrafted from second-flush Upper Assam estates, Classic Strong CTC brews a deep copper liquor with robust malty notes that pair effortlessly with milk and cardamom.', 'Dibrugarh, Assam', '12 Months', 'Airtight Container', '100% Second-Flush Assam CTC Tea', '0902', 5.00, 'Popular', 'assets/images/prod-ctc.svg', 4.8, 312, 1),
(4, 'MAZOOQ Gold Blend Tea', 'mazooq-gold-blend-tea', 'A premium Assam & Darjeeling blend offering a rich golden colour and smooth taste.', 'Selected golden-tip leaves fused with brisk Assam CTC granules. Designed for tea connoisseurs who enjoy both strength and lingering fragrance.', 'Jorhat & Nilgiri', '12 Months', 'Cool & Dry Place', '80% Assam CTC, 20% Long Leaf Orthodox Tea', '0902', 5.00, 'Gold Reserve', 'assets/images/prod-gold.svg', 4.9, 218, 1),
(4, 'MAZOOQ Special Family Blend', 'mazooq-special-family-blend', 'Balanced aroma and comforting warmth crafted for the whole family.', 'A harmonious morning and evening chai blend with medium-strong liquor and zero bitterness, making every family gathering memorable.', 'Tinsukia, Assam', '12 Months', 'Cool & Dry Place', '100% Pure Blended Assam Tea', '0902', 5.00, 'Family Pack', 'assets/images/prod-family.svg', 4.7, 164, 1),
(3, 'MAZOOQ Upper Assam Orthodox Leaf', 'mazooq-upper-assam-orthodox-leaf', 'Single-estate whole leaf Assam tea with honeyed malt and brisk finish.', 'Plucked at dawn from heritage gardens along the Brahmaputra valley. Brews a bright amber infusion best enjoyed black or with a splash of milk.', 'Sivasagar, Assam', '18 Months', 'Cool & Dry Place', '100% Whole Leaf Orthodox Assam Tea', '0902', 5.00, 'Estate Pick', 'assets/images/prod-leaf.svg', 4.9, 95, 1),
(5, 'MAZOOQ Royal Elaichi & Masala Chai', 'mazooq-royal-elaichi-masala-chai', 'Infused with real green cardamom, ginger, cinnamon and Assam CTC.', 'Authentic Indian masala chai ready in minutes. Real crushed spices blended with strong Assam tea granules for an uplifting aroma.', 'Assam & Kerala Spices', '9 Months', 'Airtight Jar', 'Assam CTC Tea, Green Cardamom, Ginger, Cinnamon, Clove', '0902', 5.00, 'New Arrival', 'assets/images/prod-masala.svg', 4.8, 142, 0),
(5, 'MAZOOQ Lemon Zest Iced Tea Mix', 'mazooq-lemon-zest-iced-tea-mix', 'Crisp Assam black tea extract with tangy lemon zest for instant iced tea.', 'Dissolves effortlessly in chilled water for a refreshing summer cooler with natural tea polyphenols and zesty citrus.', 'Assam Tea Extract', '12 Months', 'Cool & Dry Place', 'Tea Extract, Natural Lemon Powder, Cane Sugar', '2101', 12.00, 'Summer Special', 'assets/images/prod-iced.svg', 4.6, 88, 0),
(2, 'MAZOOQ Kadak Hotel & Café Blend', 'mazooq-kadak-hotel-cafe-blend', 'Extra-strong commercial grade Assam CTC for high-yield rich chai.', 'Specially formulated for hotels, cafes, and offices needing consistent colour, thick body, and unbeatable aroma in every kettle.', 'Upper Assam', '12 Months', 'Cool & Dry Place', '100% High-Density Assam CTC', '0902', 5.00, 'Value Bulk', 'assets/images/prod-hotel.svg', 4.8, 205, 0);

-- Product Variants (250g, 500g, 1kg, 2kg)
INSERT INTO `product_variants` (`product_id`, `weight_label`, `weight_grams`, `sku`, `price`, `mrp`, `stock_qty`, `low_stock_threshold`, `is_default`) VALUES
-- Product 1: Premium Dust Tea
(1, '250 g', 250, 'MZ-DUST-250', 130.00, 150.00, 420, 30, 1),
(1, '500 g', 500, 'MZ-DUST-500', 240.00, 280.00, 310, 25, 0),
(1, '1 kg', 1000, 'MZ-DUST-1000', 450.00, 520.00, 185, 20, 0),
(1, '2 kg', 2000, 'MZ-DUST-2000', 880.00, 990.00, 90, 15, 0),
-- Product 2: Classic Strong CTC
(2, '250 g', 250, 'MZ-CTC-250', 120.00, 140.00, 350, 30, 1),
(2, '500 g', 500, 'MZ-CTC-500', 230.00, 265.00, 240, 25, 0),
(2, '1 kg', 1000, 'MZ-CTC-1000', 440.00, 500.00, 140, 20, 0),
(2, '2 kg', 2000, 'MZ-CTC-2000', 850.00, 960.00, 65, 15, 0),
-- Product 3: Gold Blend Tea
(3, '250 g', 250, 'MZ-GOLD-250', 180.00, 210.00, 190, 25, 1),
(3, '500 g', 500, 'MZ-GOLD-500', 340.00, 390.00, 120, 20, 0),
(3, '1 kg', 1000, 'MZ-GOLD-1000', 650.00, 740.00, 18, 20, 0),
-- Product 4: Special Family Blend
(4, '250 g', 250, 'MZ-FAM-250', 150.00, 175.00, 260, 25, 1),
(4, '500 g', 500, 'MZ-FAM-500', 290.00, 330.00, 170, 20, 0),
(4, '1 kg', 1000, 'MZ-FAM-1000', 550.00, 620.00, 14, 20, 0),
-- Product 5: Upper Assam Orthodox Leaf
(5, '250 g', 250, 'MZ-ORTH-250', 220.00, 260.00, 110, 20, 1),
(5, '500 g', 500, 'MZ-ORTH-500', 420.00, 490.00, 75, 15, 0),
(5, '1 kg', 1000, 'MZ-ORTH-1000', 790.00, 920.00, 40, 10, 0),
-- Product 6: Royal Elaichi & Masala Chai
(6, '250 g', 250, 'MZ-MAS-250', 165.00, 195.00, 180, 20, 1),
(6, '500 g', 500, 'MZ-MAS-500', 310.00, 360.00, 95, 15, 0),
-- Product 7: Lemon Zest Iced Tea Mix
(7, '250 g', 250, 'MZ-ICE-250', 145.00, 175.00, 150, 20, 1),
(7, '500 g', 500, 'MZ-ICE-500', 275.00, 330.00, 80, 15, 0),
-- Product 8: Kadak Hotel & Cafe Blend
(8, '1 kg', 1000, 'MZ-HTL-1000', 390.00, 450.00, 200, 25, 1),
(8, '2 kg', 2000, 'MZ-HTL-2000', 760.00, 880.00, 110, 15, 0);

-- Shipping Rates (State-wise)
INSERT INTO `shipping_rates` (`state_name`, `base_rate`, `per_kg_rate`, `est_days`) VALUES
('Assam', 30.00, 20.00, '1-2 Days'),
('Meghalaya', 40.00, 25.00, '2-3 Days'),
('West Bengal', 45.00, 30.00, '2-4 Days'),
('Bihar', 55.00, 35.00, '3-5 Days'),
('Delhi', 60.00, 40.00, '3-5 Days'),
('Maharashtra', 65.00, 45.00, '4-6 Days'),
('Karnataka', 70.00, 45.00, '4-6 Days'),
('Kerala', 75.00, 50.00, '5-7 Days'),
('Tamil Nadu', 75.00, 50.00, '5-7 Days'),
('Uttar Pradesh', 60.00, 40.00, '3-5 Days'),
('Gujarat', 65.00, 45.00, '4-6 Days'),
('Rajasthan', 65.00, 45.00, '4-6 Days'),
('Other States', 70.00, 45.00, '5-7 Days');

-- Sample Orders
INSERT INTO `orders` (`order_number`, `invoice_number`, `customer_id`, `salesman_id`, `referral_code_used`, `customer_name`, `customer_phone`, `customer_email`, `shipping_address`, `shipping_city`, `shipping_state`, `shipping_pincode`, `total_weight_grams`, `subtotal`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_gst`, `shipping_charge`, `total_amount`, `payment_method`, `payment_status`, `razorpay_payment_id`, `order_status`, `courier_name`, `tracking_number`, `shipped_at`, `delivered_at`, `created_at`) VALUES
('MZ1001', 'INV-2026-1001', 1, 1, 'SALMAN5', 'Rahul Kalita', '9864055101', 'rahul.kalita@example.com', 'House 14, Zoo Road Tiniali', 'Guwahati', 'Assam', '781024', 1000, 450.00, 428.57, 10.71, 10.72, 0.00, 21.43, 50.00, 500.00, 'razorpay', 'paid', 'pay_RZP998811', 'delivered', 'Delhivery', 'DLV88291038IN', DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
('MZ1002', 'INV-2026-1002', 2, 2, 'AFZAL5', 'Fathima Begum', '9864055102', 'fathima.b@example.com', '22/A, MG Road, Panbazar', 'Guwahati', 'Assam', '781001', 2000, 880.00, 838.10, 20.95, 20.95, 0.00, 41.90, 70.00, 950.00, 'razorpay', 'paid', 'pay_RZP998812', 'shipped', 'India Post', 'ED347892061IN', DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('MZ1003', 'INV-2026-1003', 3, 1, 'SALMAN5', 'Vivek Nair', '9447055821', 'vivek.nair@example.com', 'B-204, Green Valley Apartments', 'Ernakulam', 'Kerala', '682030', 2000, 1300.00, 1238.10, 0.00, 0.00, 61.90, 61.90, 0.00, 1300.00, 'razorpay', 'paid', 'pay_RZP998813', 'processing', 'Delhivery', NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('MZ1004', 'INV-2026-1004', 4, 3, 'RAMEEZ5', 'Priya Sharma', '9811044321', 'priya.sharma@example.com', 'Plot 88, Sector 18', 'New Delhi', 'Delhi', '110001', 1000, 440.00, 419.05, 0.00, 0.00, 20.95, 20.95, 100.00, 540.00, 'cod', 'pending', NULL, 'pending', NULL, NULL, NULL, NULL, NOW());

INSERT INTO `order_items` (`order_id`, `product_id`, `variant_id`, `product_name`, `weight_label`, `hsn_code`, `qty`, `unit_price`, `gst_pct`, `gst_amount`, `line_total`) VALUES
(1, 1, 3, 'MAZOOQ Premium Dust Tea', '1 kg', '0902', 1, 450.00, 5.00, 21.43, 450.00),
(2, 1, 4, 'MAZOOQ Premium Dust Tea', '2 kg', '0902', 1, 880.00, 5.00, 41.90, 880.00),
(3, 3, 11, 'MAZOOQ Gold Blend Tea', '1 kg', '0902', 2, 650.00, 5.00, 61.90, 1300.00),
(4, 2, 7, 'MAZOOQ Classic Strong CTC', '1 kg', '0902', 1, 440.00, 5.00, 20.95, 440.00);

INSERT INTO `commissions` (`salesman_id`, `order_id`, `order_number`, `order_amount`, `commission_pct`, `commission_amount`, `status`, `note`, `released_at`) VALUES
(1, 1, 'MZ1001', 450.00, 5.00, 22.50, 'approved', 'Released on delivery', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 2, 'MZ1002', 880.00, 5.00, 44.00, 'pending', 'Pending order delivery', NULL),
(1, 3, 'MZ1003', 1300.00, 5.00, 65.00, 'pending', 'Pending order delivery', NULL),
(3, 4, 'MZ1004', 440.00, 6.00, 26.40, 'pending', 'Pending order delivery', NULL);

INSERT INTO `wallet_transactions` (`salesman_id`, `type`, `amount`, `balance_after`, `reference_type`, `reference_id`, `description`) VALUES
(1, 'credit', 22.50, 4860.00, 'commission', 1, 'Commission for Order #MZ1001'),
(1, 'withdrawal', 2000.00, 4837.50, 'withdrawal', 1, 'Bank Payout UTR2026112001');

INSERT INTO `withdrawal_requests` (`salesman_id`, `amount`, `bank_name`, `bank_account_no`, `bank_ifsc`, `status`, `admin_note`, `transaction_ref`, `processed_at`) VALUES
(1, 2000.00, 'State Bank of India', '38910021456', 'SBIN0001234', 'paid', 'Transferred via IMPS', 'UTR2026112001', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 1500.00, 'HDFC Bank', '501002938471', 'HDFC0000412', 'pending', NULL, NULL, NULL);

INSERT INTO `product_reviews` (`product_id`, `customer_name`, `rating`, `comment`) VALUES
(1, 'Ananya Das', 5, 'Authentic Assam kadak aroma! One spoon gives rich colour and great taste.'),
(1, 'Bikramjit Borah', 5, 'Best dust tea we have tried at home. Fast delivery in Guwahati.'),
(2, 'Sandeep Menon', 5, 'Strong malty CTC, perfect for morning ginger chai.'),
(3, 'Meenakshi Iyer', 5, 'Gold Blend has a wonderful smooth finish and fragrance.');

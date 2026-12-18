-- MAZOOQ Tea - India Post External Integration Migration (v3)
USE `mazooq_tea`;

CREATE TABLE IF NOT EXISTS `indiapost_shipments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `order_number` VARCHAR(30) NOT NULL,
  `barcode_no` VARCHAR(20) NOT NULL UNIQUE,
  `article_type` VARCHAR(40) NOT NULL DEFAULT 'SP_INLAND_PARCEL',
  `contract_id` VARCHAR(20) NULL,
  `bulk_customer_id` VARCHAR(20) NULL,
  `pickup_or_dropoff` ENUM('PICKUP','DROPOFF') NOT NULL DEFAULT 'DROPOFF',
  `office_id` VARCHAR(12) NULL,
  `delivery_office_name` VARCHAR(120) NULL,
  `batch_id` VARCHAR(100) NULL,
  `mail_booking_dom_id` VARCHAR(60) NULL,
  `correlation_id` VARCHAR(120) NULL,
  `calculated_tariff` DECIMAL(10,2) NULL,
  `booking_status` ENUM('booked','failed','cancelled','delivered','rts') NOT NULL DEFAULT 'booked',
  `last_event_code` VARCHAR(60) NULL,
  `last_event_desc` VARCHAR(255) NULL,
  `last_event_office` VARCHAR(120) NULL,
  `last_event_at` DATETIME NULL,
  `del_status` VARCHAR(60) NULL,
  `tracking_history_json` LONGTEXT NULL,
  `raw_response` LONGTEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ip_order` (`order_id`),
  INDEX `idx_ip_ordnum` (`order_number`),
  CONSTRAINT `fk_ip_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `indiapost_webhook_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `article_number` VARCHAR(30) NULL,
  `event_code` VARCHAR(60) NULL,
  `event_description` VARCHAR(255) NULL,
  `event_office_name` VARCHAR(120) NULL,
  `source_ip` VARCHAR(45) NULL,
  `payload_json` LONGTEXT NOT NULL,
  `processed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ipw_art` (`article_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('indiapost_env', 'sandbox'),
('indiapost_base_url', 'https://test.cept.gov.in'),
('indiapost_username', ''),
('indiapost_password', ''),
('indiapost_bulk_customer_id', '3000064781'),
('indiapost_contract_id_sp', '41585456'),
('indiapost_contract_id_bp', '41678990'),
('indiapost_contract_id_24sp', '41469430'),
('indiapost_contract_id_24parspl', '41918281'),
('indiapost_contract_id_48sp', '41471113'),
('indiapost_sender_pincode', '786001'),
('indiapost_sender_office_id', ''),
('indiapost_sender_office_name', ''),
('indiapost_pickup_or_dropoff', 'DROPOFF'),
('indiapost_awb_prefix', 'CX'),
('indiapost_awb_suffix', 'IN'),
('indiapost_awb_next_seq', '46513450'),
('indiapost_awb_end_seq', '46519449'),
('indiapost_webhook_secret', ''),
('indiapost_access_token', ''),
('indiapost_token_expires_at', '0');

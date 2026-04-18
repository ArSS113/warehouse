-- Warehouse Module Installation SQL
-- Module: warehouse
-- Version: 1.0.0

-- Table: warehouse_employee
-- Purpose: Store employee information and roles
CREATE TABLE IF NOT EXISTS `warehouse_employee` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `manager_id` INT UNSIGNED DEFAULT NULL,
  `scanner_hash` VARCHAR(64) UNIQUE,
  `role` ENUM('head','accept_mgr','ship_mgr','worker') NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_manager` (`manager_id`),
  INDEX `idx_role` (`role`),
  INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: warehouse_order
-- Purpose: Store orders for processing
CREATE TABLE IF NOT EXISTS `warehouse_order` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `external_code` VARCHAR(64) UNIQUE,
  `marketplace` VARCHAR(32),
  `brand` VARCHAR(64),
  `status` ENUM('new','accepting','completed','perstock','oversort','shortage','returned') DEFAULT 'new',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_status` (`status`),
  INDEX `idx_external_code` (`external_code`),
  INDEX `idx_marketplace` (`marketplace`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: warehouse_box
-- Purpose: Store box information for orders
CREATE TABLE IF NOT EXISTS `warehouse_box` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT UNSIGNED NOT NULL,
  `box_number` VARCHAR(32),
  `qr_code` VARCHAR(64) UNIQUE,
  `items_count` INT DEFAULT 0,
  `status` ENUM('open','closed','shipped') DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `warehouse_order`(`id`) ON DELETE CASCADE,
  INDEX `idx_order_status` (`order_id`,`status`),
  INDEX `idx_qr_code` (`qr_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: warehouse_scan_item
-- Purpose: Store scanned items in boxes
CREATE TABLE IF NOT EXISTS `warehouse_scan_item` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `box_id` INT UNSIGNED NOT NULL,
  `employee_id` INT UNSIGNED NOT NULL,
  `barcode` VARCHAR(64),
  `is_returned` TINYINT(1) DEFAULT 0,
  `scanned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`box_id`) REFERENCES `warehouse_box`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`employee_id`) REFERENCES `warehouse_employee`(`id`) ON DELETE CASCADE,
  INDEX `idx_box_returned` (`box_id`,`is_returned`),
  INDEX `idx_barcode` (`barcode`),
  INDEX `idx_scanned_at` (`scanned_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

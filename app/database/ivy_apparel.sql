-- ============================================================
-- IVY APPAREL ECOMMERCE - COMPLETE DATABASE (v2.0)
-- Safe for re-runs - includes RBAC, OTP, sessions, payments
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `admin_logs` CASCADE;
DROP TABLE IF EXISTS `activity_logs` CASCADE;
DROP TABLE IF EXISTS `esewa_transactions` CASCADE;
DROP TABLE IF EXISTS `payments` CASCADE;
DROP TABLE IF EXISTS `order_items` CASCADE;
DROP TABLE IF EXISTS `orders` CASCADE;
DROP TABLE IF EXISTS `wishlist` CASCADE;
DROP TABLE IF EXISTS `cart` CASCADE;
DROP TABLE IF EXISTS `reviews` CASCADE;
DROP TABLE IF EXISTS `product_images` CASCADE;
DROP TABLE IF EXISTS `products` CASCADE;
DROP TABLE IF EXISTS `categories` CASCADE;
DROP TABLE IF EXISTS `feedback` CASCADE;
DROP TABLE IF EXISTS `subscribers` CASCADE;
DROP TABLE IF EXISTS `notifications` CASCADE;
DROP TABLE IF EXISTS `admin_activity_log` CASCADE;
DROP TABLE IF EXISTS `otp_verifications` CASCADE;
DROP TABLE IF EXISTS `user_sessions` CASCADE;
DROP TABLE IF EXISTS `permissions` CASCADE;
DROP TABLE IF EXISTS `roles` CASCADE;
DROP TABLE IF EXISTS `admins` CASCADE;
DROP TABLE IF EXISTS `users` CASCADE;
DROP TABLE IF EXISTS `settings` CASCADE;
DROP TABLE IF EXISTS `coupons` CASCADE;
DROP TABLE IF EXISTS `banners` CASCADE;
SET FOREIGN_KEY_CHECKS = 1;

CREATE DATABASE IF NOT EXISTS `ivy_apparel` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ivy_apparel`;

-- ============================================================
-- 1. ROLES (RBAC)
-- ============================================================
CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. PERMISSIONS
-- ============================================================
CREATE TABLE `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `resource` VARCHAR(100) NOT NULL,
  `action` ENUM('create','read','update','delete','manage') NOT NULL,
  `allowed` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_resource_action` (`role_id`,`resource`,`action`),
  INDEX `idx_permissions_role` (`role_id`),
  CONSTRAINT `fk_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. USERS (customers)
-- ============================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL DEFAULT 3,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT,
  `city` VARCHAR(100) DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `zip` VARCHAR(20) DEFAULT NULL,
  `country` VARCHAR(100) DEFAULT 'Nepal',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `status` ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
  `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` TIMESTAMP NULL DEFAULT NULL,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `google_id` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('user','admin') DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  INDEX `idx_users_status` (`status`),
  INDEX `idx_users_role` (`role_id`),
  INDEX `idx_users_google` (`google_id`),
  INDEX `idx_users_deleted` (`deleted_at`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. ADMINS
-- ============================================================
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive','blocked','disabled') NOT NULL DEFAULT 'active',
  `is_superadmin` TINYINT(1) NOT NULL DEFAULT 0,
  `promoted_by` INT UNSIGNED DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` TIMESTAMP NULL DEFAULT NULL,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`),
  INDEX `idx_admins_status` (`status`),
  INDEX `idx_admins_role` (`role_id`),
  INDEX `idx_admins_superadmin` (`is_superadmin`),
  INDEX `idx_admins_deleted` (`deleted_at`),
  CONSTRAINT `fk_admins_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_admins_created_by` FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. USER SESSIONS
-- ============================================================
CREATE TABLE `user_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `session_token` VARCHAR(255) NOT NULL UNIQUE,
  `refresh_token` VARCHAR(255) DEFAULT NULL,
  `device_info` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_activity` TIMESTAMP NULL DEFAULT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_token` (`session_token`),
  INDEX `idx_sessions_user` (`user_id`),
  INDEX `idx_sessions_admin` (`admin_id`),
  INDEX `idx_sessions_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. OTP VERIFICATIONS
-- ============================================================
CREATE TABLE `otp_verifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `email` VARCHAR(191) NOT NULL,
  `otp_hash` VARCHAR(255) NOT NULL,
  `purpose` ENUM('login','register','forgot_password','email_verification','payment_verification','admin_login') NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `expires_at` TIMESTAMP NOT NULL,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_otp_email` (`email`),
  INDEX `idx_otp_purpose` (`purpose`),
  INDEX `idx_otp_expires` (`expires_at`),
  INDEX `idx_otp_verified` (`is_verified`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. CATEGORIES
-- ============================================================
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `description` TEXT,
  `image` VARCHAR(255) DEFAULT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  INDEX `idx_categories_parent` (`parent_id`),
  INDEX `idx_categories_status` (`status`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. PRODUCTS
-- ============================================================
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(280) NOT NULL UNIQUE,
  `description` TEXT,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `sale_price` DECIMAL(10,2) DEFAULT NULL,
  `cost_price` DECIMAL(10,2) DEFAULT NULL,
  `sku` VARCHAR(100) DEFAULT NULL UNIQUE,
  `stock` INT NOT NULL DEFAULT 0,
  `low_stock_threshold` INT NOT NULL DEFAULT 5,
  `sizes` TEXT,
  `colors` TEXT,
  `weight` DECIMAL(8,2) DEFAULT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive','draft','out_of_stock','discontinued') NOT NULL DEFAULT 'draft',
  `total_sales` INT UNSIGNED NOT NULL DEFAULT 0,
  `rating` DECIMAL(3,2) DEFAULT 0.00,
  `review_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  INDEX `idx_products_category` (`category_id`),
  INDEX `idx_products_status` (`status`),
  INDEX `idx_products_featured` (`featured`),
  INDEX `idx_products_price` (`price`),
  INDEX `idx_products_stock` (`stock`),
  FULLTEXT INDEX `ft_products_search` (`name`,`description`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. PRODUCT IMAGES
-- ============================================================
CREATE TABLE `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_prodimg_product` (`product_id`),
  CONSTRAINT `fk_prodimg_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. ORDERS
-- ============================================================
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL,
  `coupon_id` INT UNSIGNED DEFAULT NULL,
  `coupon_code` VARCHAR(50) DEFAULT NULL,
  `payment_method` VARCHAR(50) DEFAULT 'cod',
  `esewa_txn_id` VARCHAR(255) DEFAULT NULL,
  `esewa_status` VARCHAR(50) DEFAULT NULL,
  `payment_status` ENUM('pending','processing','completed','paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
  `order_status` ENUM('pending','confirmed','processing','shipped','delivered','cancelled','returned') NOT NULL DEFAULT 'pending',
  `shipping_name` VARCHAR(100) NOT NULL,
  `shipping_phone` VARCHAR(20) NOT NULL,
  `shipping_address` TEXT NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_state` VARCHAR(100) DEFAULT NULL,
  `shipping_zip` VARCHAR(20) DEFAULT NULL,
  `shipping_country` VARCHAR(100) NOT NULL DEFAULT 'Nepal',
  `notes` TEXT,
  `admin_notes` TEXT,
  `tracking_number` VARCHAR(100) DEFAULT NULL,
  `estimated_delivery` DATE DEFAULT NULL,
  `delivered_at` TIMESTAMP NULL DEFAULT NULL,
  `cancelled_at` TIMESTAMP NULL DEFAULT NULL,
  `cancellation_reason` TEXT,
  `refunded_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  INDEX `idx_orders_user` (`user_id`),
  INDEX `idx_orders_status` (`order_status`),
  INDEX `idx_orders_payment_status` (`payment_status`),
  INDEX `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. ORDER ITEMS
-- ============================================================
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `product_sku` VARCHAR(100) DEFAULT NULL,
  `product_image` VARCHAR(255) DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `size` VARCHAR(50) DEFAULT NULL,
  `color` VARCHAR(50) DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_orderitems_order` (`order_id`),
  INDEX `idx_orderitems_product` (`product_id`),
  CONSTRAINT `fk_orderitems_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_orderitems_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. PAYMENTS
-- ============================================================
CREATE TABLE `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'NPR',
  `payment_status` ENUM('pending','processing','completed','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
  `transaction_id` VARCHAR(255) DEFAULT NULL,
  `gateway_response` JSON DEFAULT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `refunded_at` TIMESTAMP NULL DEFAULT NULL,
  `refund_amount` DECIMAL(10,2) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_payments_order` (`order_id`),
  INDEX `idx_payments_user` (`user_id`),
  INDEX `idx_payments_status` (`payment_status`),
  CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. ESEWA TRANSACTIONS
-- ============================================================
CREATE TABLE `esewa_transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `transaction_code` VARCHAR(255) DEFAULT NULL,
  `reference_id` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','completed','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `signature` VARCHAR(512) DEFAULT NULL,
  `request_data` JSON DEFAULT NULL,
  `response_data` JSON DEFAULT NULL,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `failure_reason` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_esewa_order` (`order_id`),
  INDEX `idx_esewa_user` (`user_id`),
  INDEX `idx_esewa_transaction` (`transaction_code`),
  INDEX `idx_esewa_status` (`status`),
  CONSTRAINT `fk_esewa_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_esewa_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. FEEDBACK
-- ============================================================
CREATE TABLE `feedback` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `subject` VARCHAR(255) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `rating` TINYINT UNSIGNED DEFAULT NULL,
  `status` ENUM('pending','read','replied','spam') NOT NULL DEFAULT 'pending',
  `admin_reply` TEXT,
  `replied_at` TIMESTAMP NULL DEFAULT NULL,
  `reply_read` TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_feedback_user` (`user_id`),
  INDEX `idx_feedback_status` (`status`),
  CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. NOTIFICATIONS
-- ============================================================
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('order','stock','user','review','system','feedback','payment') NOT NULL DEFAULT 'system',
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT,
  `link` VARCHAR(500) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_notif_type` (`type`),
  INDEX `idx_notif_read` (`is_read`),
  INDEX `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 16. ACTIVITY LOGS (user activities)
-- ============================================================
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `type` ENUM('login','logout','register','order','payment','review','feedback','wishlist','cart','profile_update','password_change') NOT NULL,
  `description` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `metadata` JSON DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_actlogs_user` (`user_id`),
  INDEX `idx_actlogs_type` (`type`),
  INDEX `idx_actlogs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 17. ADMIN ACTIVITY LOG
-- ============================================================
CREATE TABLE `admin_activity_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED DEFAULT NULL,
  `admin_name` VARCHAR(100) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_adminlogs_admin` (`admin_id`),
  INDEX `idx_adminlogs_action` (`action`),
  INDEX `idx_adminlogs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 18. CART
-- ============================================================
CREATE TABLE `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `size` VARCHAR(50) DEFAULT NULL,
  `color` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_user_product` (`user_id`,`product_id`,`size`,`color`),
  INDEX `idx_cart_user` (`user_id`),
  INDEX `idx_cart_product` (`product_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 19. WISHLIST
-- ============================================================
CREATE TABLE `wishlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wishlist_user_product` (`user_id`,`product_id`),
  INDEX `idx_wishlist_user` (`user_id`),
  INDEX `idx_wishlist_product` (`product_id`),
  CONSTRAINT `fk_wishlist_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wishlist_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- EXISTING TABLES (kept for backwards compatibility)
-- ============================================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `value` DECIMAL(10,2) NOT NULL,
  `min_order` DECIMAL(10,2) DEFAULT 0.00,
  `max_uses` INT DEFAULT NULL,
  `used_count` INT DEFAULT 0,
  `expiry_date` DATE DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) DEFAULT NULL,
  `subtitle` VARCHAR(255) DEFAULT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(255) NOT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` INT NOT NULL,
  `comment` TEXT,
  `status` ENUM('pending','approved','rejected') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DEFAULT SEED DATA
-- ============================================================

-- ROLES
INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`) VALUES
(1, 'Superadmin', 'superadmin', 'Full system access with all privileges', 1),
(2, 'Admin', 'admin', 'Administrative access with assigned permissions', 1),
(3, 'Customer', 'customer', 'Regular registered customer', 1);

-- PERMISSIONS
INSERT INTO `permissions` (`role_id`, `resource`, `action`, `allowed`) VALUES
(1, 'all', 'manage', 1),
(2, 'products', 'create', 1),(2, 'products', 'read', 1),(2, 'products', 'update', 1),(2, 'products', 'delete', 1),
(2, 'categories', 'create', 1),(2, 'categories', 'read', 1),(2, 'categories', 'update', 1),(2, 'categories', 'delete', 1),
(2, 'orders', 'read', 1),(2, 'orders', 'update', 1),
(2, 'users', 'read', 1),(2, 'users', 'update', 1),
(2, 'reviews', 'read', 1),(2, 'reviews', 'update', 1),(2, 'reviews', 'delete', 1),
(2, 'feedbacks', 'read', 1),(2, 'feedbacks', 'update', 1),
(2, 'coupons', 'create', 1),(2, 'coupons', 'read', 1),(2, 'coupons', 'update', 1),(2, 'coupons', 'delete', 1),
(2, 'banners', 'create', 1),(2, 'banners', 'read', 1),(2, 'banners', 'update', 1),(2, 'banners', 'delete', 1),
(2, 'reports', 'read', 1),
(2, 'settings', 'read', 1),(2, 'settings', 'update', 1);

-- SUPERADMIN (password: Admin@123456)
INSERT INTO `admins` (`id`, `role_id`, `name`, `email`, `password`, `is_superadmin`, `status`) VALUES
(1, 1, 'Super Admin', 'admin@ivyapparel.com', '$2y$10$q9c/ap1s7uTRn7n4/bfqn.qt6lETym20DyeK0i2eiiDiWMm2vuaby', 1, 'active');

-- SETTINGS
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Ivy Apparel'),
('site_description', 'Premium Ladies Wear Shopping'),
('site_email', 'info@ivyapparel.com'),
('site_phone', '+977-1-4XXXXXX'),
('site_address', 'Durbar Marg, Kathmandu, Nepal'),
('social_facebook', '#'),
('social_instagram', '#'),
('social_twitter', '#'),
('social_youtube', '#'),
('currency', 'RS'),
('shipping_fee', '200'),
('free_shipping_min', '5000');

-- NOTIFICATIONS
INSERT INTO `notifications` (`type`, `title`, `message`, `link`) VALUES
('system', 'Ivy Apparel is live!', 'Welcome to the admin panel. Start managing your store.', 'admin/index.php');

-- CATEGORIES
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `parent_id`, `sort_order`) VALUES
(1,'Casual Dresses','casual-dresses','Everyday fashion dresses for girls',NULL,1),
(2,'Crop Tops & Oversized T-Shirts','crop-tops','Trendy crop tops and oversized tees',NULL,2),
(3,'Co-ord Sets','co-ord-sets','Matching two-piece sets',NULL,3),
(4,'Party Wear Dresses','party-wear','Elegant dresses for events',NULL,4),
(5,'Jeans & Bottom Wear','bottom-wear','Jeans, cargo pants, skirts',NULL,5),
(6,'Oversized Dresses','oversized-dresses','Relaxed fit oversized dresses',1,1),
(7,'Floral Dresses','floral-dresses','Beautiful floral print dresses',1,3),
(8,'Cotton Dresses','cotton-dresses','Breathable cotton dresses',1,4),
(9,'Summer Dresses','summer-dresses','Light and airy summer dresses',1,5),
(10,'Graphic Tees','graphic-tees','Trendy graphic printed t-shirts',2,1),
(11,'Oversized T-Shirts','oversized-tshirts','Comfortable oversized t-shirts',2,3),
(12,'Bodycon Dresses','bodycon-dresses','Figure-hugging bodycon dresses',4,1),
(13,'Baggy Jeans','baggy-jeans','Trendy loose-fit baggy jeans',5,1),
(14,'Skirts','skirts','Diverse range of skirts',5,4);

-- PRODUCTS
INSERT INTO `products` (`id`, `name`, `slug`, `short_description`, `price`, `sale_price`, `category_id`, `sizes`, `colors`, `stock`, `sku`, `featured`, `status`) VALUES
(1,'Cotton Kurti with Palazoo','cotton-kurti-palazoo','Stylish cotton kurti with palazzo set',1599,1299,1,'S,M,L,XL','Red,Blue,Green',50,'KUR-001',1,'active'),
(2,'Designer Lehenga Choli','designer-lehenga-choli','Festival wear lehenga choli with embroidery',5999,4499,12,'S,M,L,XL','Maroon,Pink,Gold',20,'LEH-001',1,'active'),
(3,'Nepali Dhaka Print Kurta','nepali-dhaka-print-kurta','Traditional Dhaka print kurta',2499,1999,1,'S,M,L,XL','Red,Green,Yellow',30,'DHK-001',1,'active'),
(4,'Anarkali Dress with Dupatta','anarkali-dress-dupatta','Elegant Anarkali dress for occasions',3999,NULL,12,'M,L,XL','Mustard,Teal,Burgundy',25,'ANK-001',0,'active'),
(5,'Floral Maxi Dress','floral-maxi-dress','Floral print flowy maxi dress',2999,2499,7,'S,M,L,XL','Pink,Blue,Yellow',35,'MAX-001',1,'active'),
(6,'Bodycon Midi Dress','bodycon-midi-dress','Party wear bodycon midi dress',2199,1799,12,'S,M,L','Black,Red,White',40,'BOD-001',0,'active'),
(7,'Off-Shoulder Crop Top','off-shoulder-crop-top','Trendy off-shoulder crop top',1299,999,10,'S,M,L','Black,White,Coral',45,'TOP-001',0,'active'),
(8,'High-Waist Denim Jeans','high-waist-denim-jeans','Stretchable high-waist denim jeans',2499,1999,13,'26,28,30,32','Blue,Black,Grey',50,'JNS-001',1,'active'),
(9,'Pashmina Wrap Shawl','pashmina-wrap-shawl','Luxurious Nepali pashmina shawl',3499,2999,1,'One Size','Beige,Grey,Black,Burgundy',25,'PAS-001',1,'active'),
(10,'Women Yoga Set','women-yoga-set','Two-piece yoga workout set',2799,2299,3,'S,M,L,XL','Purple,Pink,Black',30,'YOG-001',1,'active'),
(11,'Silk Saree with Blouse','silk-saree-blouse','Traditional silk saree for festive wear',7999,6499,12,'One Size','Red,Gold,Green,Purple',15,'SAR-001',1,'active'),
(12,'Casual Palazzo Set','casual-palazzo-set','Cotton palazzo set for daily wear',1799,1499,8,'S,M,L,XL','Pink,Blue,Green,Black',60,'PAL-001',0,'active');

INSERT INTO `product_images` (`product_id`, `image`, `sort_order`) VALUES
(1,'placeholder.svg',0),(2,'placeholder.svg',0),(3,'placeholder.svg',0),(4,'placeholder.svg',0),
(5,'placeholder.svg',0),(6,'placeholder.svg',0),(7,'placeholder.svg',0),(8,'placeholder.svg',0),
(9,'placeholder.svg',0),(10,'placeholder.svg',0),(11,'placeholder.svg',0),(12,'placeholder.svg',0);

INSERT INTO `banners` (`title`, `subtitle`, `link`, `status`, `sort_order`) VALUES
('New Nepali Collection 2026','Trendy fashion for Nepali girls','shop.php','active',1),
('Dhaka Collection','Traditional meets modern','shop.php?category=1','active',2),
('Up to RS 2000 Off','Limited time offer on ethnic wear','shop.php?category=12','active',3);

INSERT INTO `coupons` (`code`, `type`, `value`, `min_order`, `max_uses`, `expiry_date`, `status`) VALUES
('WELCOME10','percentage',10.00,500.00,100,'2026-12-31','active'),
('SAVE200','fixed',200.00,1500.00,50,'2026-12-31','active'),
('FESTIVE15','percentage',15.00,1000.00,75,'2026-09-30','active');

INSERT INTO `users` (`id`, `role_id`, `name`, `email`, `password`, `role`, `email_verified_at`, `status`) VALUES
(1, 3, 'Test Customer', 'customer@ivyapparel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NOW(), 'active');

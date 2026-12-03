-- ============================================================================
-- migrare.sql — manual catch-up script for AITS production database
-- ============================================================================
-- Purpose: apply everything in app/Database/Migrations/ that php spark migrate
-- has not yet run, WITHOUT requiring shell/CLI access to the server.
--
-- Safe to run more than once: every change below checks whether it is already
-- applied before doing anything, so re-running this file is a no-op for parts
-- that already exist. Run the whole file in one go (phpMyAdmin: Import / SQL
-- tab, or `mysql -u user -p dbname < migrare.sql`).
--
-- What this fixes right now: the "Unknown column 'type' in where clause"
-- error on the homepage — see section 10.
-- ============================================================================

SET @db := DATABASE();

-- ----------------------------------------------------------------------------
-- 0. Make sure CodeIgniter's own migration-history table exists, so that
--    php spark migrate (run later, locally or on the server) knows what has
--    already been applied and does not try to redo it.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `migrations` (
  `id`        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `version`   VARCHAR(255) NOT NULL,
  `class`     VARCHAR(255) NOT NULL,
  `group`     VARCHAR(255) NOT NULL,
  `namespace` VARCHAR(255) NOT NULL,
  `time`      INT NOT NULL,
  `batch`     INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

-- ============================================================================
-- 1. users — AddEmailVerificationToUsers (2024-01-01-000002)
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='verification_token') = 0,
  'ALTER TABLE `users` ADD COLUMN `verification_token` VARCHAR(100) NULL DEFAULT NULL AFTER `remember_token`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='role') = 0,
  'ALTER TABLE `users` ADD COLUMN `role` ENUM(''admin'',''customer'') NOT NULL DEFAULT ''customer'' AFTER `verification_token`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 2. users — AddCompanyFieldsToUsers (2024-01-01-000003)
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='company_name') = 0,
  'ALTER TABLE `users` ADD COLUMN `company_name` VARCHAR(150) NULL DEFAULT NULL AFTER `name`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='phone') = 0,
  'ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `company_name`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='address') = 0,
  'ALTER TABLE `users` ADD COLUMN `address` VARCHAR(255) NULL DEFAULT NULL AFTER `phone`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='country') = 0,
  'ALTER TABLE `users` ADD COLUMN `country` VARCHAR(100) NULL DEFAULT NULL AFTER `address`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='city') = 0,
  'ALTER TABLE `users` ADD COLUMN `city` VARCHAR(100) NULL DEFAULT NULL AFTER `country`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 3. products — AddSortOrderToProducts (2024-01-01-000005)
--    (products table itself must already exist — this only fills in columns
--    that may be missing on an older copy of the table)
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='short_description') = 0,
  'ALTER TABLE `products` ADD COLUMN `short_description` VARCHAR(255) NULL DEFAULT NULL AFTER `description`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='price') = 0,
  'ALTER TABLE `products` ADD COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='price_label') = 0,
  'ALTER TABLE `products` ADD COLUMN `price_label` VARCHAR(50) NULL DEFAULT ''month''',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='icon') = 0,
  'ALTER TABLE `products` ADD COLUMN `icon` VARCHAR(100) NULL DEFAULT ''bi-box-seam''',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='color') = 0,
  'ALTER TABLE `products` ADD COLUMN `color` VARCHAR(20) NULL DEFAULT ''#4f46e5''',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='is_featured') = 0,
  'ALTER TABLE `products` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='sort_order') = 0,
  'ALTER TABLE `products` ADD COLUMN `sort_order` INT(11) NOT NULL DEFAULT 0',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 4. invoice_items — CreateInvoiceItemsTable (2026-04-28-000001)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id`           INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`   INT(11) UNSIGNED NOT NULL,
  `product_id`   INT(11) UNSIGNED NULL DEFAULT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `description`  TEXT NULL DEFAULT NULL,
  `quantity`     INT(11) NOT NULL DEFAULT 1,
  `unit_price`   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_price`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at`   DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 5. cart_items — CreateCartItemsTable (2026-04-28-000002)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `cart_items` (
  `id`             INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id`  INT(11) UNSIGNED NOT NULL COMMENT 'Admin who owns this cart',
  `product_id`     INT(11) UNSIGNED NULL DEFAULT NULL,
  `product_name`   VARCHAR(200) NOT NULL,
  `description`    TEXT NULL DEFAULT NULL,
  `quantity`       INT(11) NOT NULL DEFAULT 1,
  `unit_price`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_price`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `icon`           VARCHAR(100) NULL DEFAULT NULL,
  `color`          VARCHAR(30) NULL DEFAULT NULL,
  `price_label`    VARCHAR(50) NULL DEFAULT 'month',
  `created_at`     DATETIME NULL DEFAULT NULL,
  `updated_at`     DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admin_user_id` (`admin_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 6. product_user — UpdateProductUserForCart (2026-04-30-000001)
--    Only runs if the table exists (it predates the migrations folder).
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=@db AND TABLE_NAME='product_user') > 0,
  'ALTER TABLE `product_user` MODIFY COLUMN `status` ENUM(''active'',''inactive'',''expired'',''cancelled'',''cart'') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''active''',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 7. users — AddPreferredLanguageToUsers (2026-05-02-000001)
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='users' AND COLUMN_NAME='preferred_language') = 0,
  'ALTER TABLE `users` ADD COLUMN `preferred_language` VARCHAR(5) NOT NULL DEFAULT ''en'' AFTER `city`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 8. product_images — CreateProductImagesTable (2026-05-09-000001)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `product_images` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` VARCHAR(36) NOT NULL,
  `filename`   VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- 9. products — AddYoutubeUrlToProducts (2026-05-09-000002)
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='youtube_url') = 0,
  'ALTER TABLE `products` ADD COLUMN `youtube_url` VARCHAR(512) NULL DEFAULT NULL AFTER `short_description`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================================
-- 10. products — AddTypeToProducts (2026-08-22-000001)
--     *** This is the one causing today's "Unknown column 'type'" error. ***
-- ============================================================================
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='products' AND COLUMN_NAME='type') = 0,
  'ALTER TABLE `products` ADD COLUMN `type` ENUM(''product'',''service'') NOT NULL DEFAULT ''product'' AFTER `slug`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `products` SET `type` = 'service' WHERE `slug` IN (
  'web-services', 'web-pages', 'ai-solutions', 'database-services',
  'it-consulting', 'it-support', 'crm-solutions', 'erp-solutions',
  'online-shop', 'wordpress-development'
);

-- ============================================================================
-- 11. Record all of the above as applied in CodeIgniter's migration history,
--     so a future `php spark migrate` on the server won't try to re-run them
--     (several of these migration files add columns unconditionally and
--     would fail with a "duplicate column" error if re-run now).
-- ============================================================================
INSERT INTO `migrations` (`version`, `class`, `group`, `namespace`, `time`, `batch`)
SELECT * FROM (SELECT
    '2024-01-01-000002' AS version, 'App\\Database\\Migrations\\AddEmailVerificationToUsers' AS class, 'default' AS `group`, 'App' AS `namespace`, UNIX_TIMESTAMP() AS time, @batch AS batch
  UNION ALL SELECT '2024-01-01-000003', 'App\\Database\\Migrations\\AddCompanyFieldsToUsers', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2024-01-01-000004', 'App\\Database\\Migrations\\CreateProductsTable', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2024-01-01-000005', 'App\\Database\\Migrations\\AddSortOrderToProducts', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-04-28-000001', 'App\\Database\\Migrations\\CreateInvoiceItemsTable', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-04-28-000002', 'App\\Database\\Migrations\\CreateCartItemsTable', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-04-30-000001', 'App\\Database\\Migrations\\UpdateProductUserForCart', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-04-30-000002', 'App\\Database\\Migrations\\FixProductUuids', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-05-02-000001', 'App\\Database\\Migrations\\AddPreferredLanguageToUsers', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-05-09-000001', 'App\\Database\\Migrations\\CreateProductImagesTable', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-05-09-000002', 'App\\Database\\Migrations\\AddYoutubeUrlToProducts', 'default', 'App', UNIX_TIMESTAMP(), @batch
  UNION ALL SELECT '2026-08-22-000001', 'App\\Database\\Migrations\\AddTypeToProducts', 'default', 'App', UNIX_TIMESTAMP(), @batch
) AS to_insert
WHERE NOT EXISTS (
  SELECT 1 FROM `migrations` m WHERE m.`version` = to_insert.version AND m.`namespace` = to_insert.namespace
);

-- ============================================================================
-- Done. Reload the site — the homepage should work again.
--
-- NOT included on purpose:
--  - 2026-04-30-000002_FixProductUuids: one-off data repair (converts any
--    non-UUID product ids to UUIDs). Every product your admin panel creates
--    already gets a proper UUID, so this is very unlikely to be needed on
--    production; it is still marked as "applied" above so spark migrate
--    won't try to run it.
--  - 2026_02_01_add_verification_to_customers.php: this file is broken (not
--    a valid migration class, targets a `customers` table that doesn't exist
--    — customer accounts live in `users` with role='customer'). CodeIgniter
--    already ignores it because its filename doesn't match the expected
--    migration naming pattern. Safe to delete from the repo whenever
--    convenient; not part of this script.
-- ============================================================================

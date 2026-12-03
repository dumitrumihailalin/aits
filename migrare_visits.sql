-- ============================================================================
-- migrare_visits.sql — contor de vizite (CreateVisitsTable, 2026-11-21-000001)
-- Rulează o singură dată în phpMyAdmin (tab SQL). Sigur de rulat de mai multe ori.
-- ============================================================================
CREATE TABLE IF NOT EXISTS `visits` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `ip_hash`    CHAR(64)      NOT NULL,
  `page`       VARCHAR(255)  NOT NULL,
  `referrer`   VARCHAR(500)  NULL,
  `user_agent` VARCHAR(500)  NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_page` (`page`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `migrations` (`version`, `class`, `group`, `namespace`, `time`, `batch`)
SELECT '2026-11-21-000001', 'App\Database\Migrations\CreateVisitsTable', 'default', 'App', UNIX_TIMESTAMP(),
       (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations` m2)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `migrations` m WHERE m.`version` = '2026-11-21-000001' AND m.`namespace` = 'App');

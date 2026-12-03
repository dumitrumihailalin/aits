<?php

namespace App\Libraries;

use Ramsey\Uuid\Uuid;

/**
 * Database structure for staff members (role "member") and the
 * member <-> record history pivots (product_member, invoice_member, ticket_member).
 *
 * Production has no shell, so install() runs lazily from the admin filter.
 * Everything here is idempotent. Column types are copied from the referenced
 * id columns so the foreign keys match whatever the live schema uses.
 */
class MemberSchema
{
    private const CACHE_KEY = 'member_schema_v1';

    /** Tables that get a member_id (creator) foreign key. */
    public const OWNED_TABLES = ['products', 'product_features', 'invoices', 'support_tickets'];

    /** History pivots: subject => [pivot table, parent table]. */
    public const PIVOTS = [
        'product' => ['product_member', 'products'],
        'invoice' => ['invoice_member', 'invoices'],
        'ticket'  => ['ticket_member', 'support_tickets'],
    ];

    public static function ensure(): void
    {
        if (cache(self::CACHE_KEY)) {
            return;
        }

        try {
            self::install();
            cache()->save(self::CACHE_KEY, 1, 86400 * 30);
        } catch (\Throwable $e) {
            log_message('error', 'MemberSchema::install failed: ' . $e->getMessage());
        }
    }

    public static function install(): void
    {
        $db = \Config\Database::connect();

        // ── 1. "member" role ────────────────────────────────
        if (! $db->table('roles')->where('slug', 'member')->get()->getRow()) {
            $fields = $db->getFieldNames('roles');
            $row    = ['name' => 'Member', 'slug' => 'member'];
            if (self::isTextId($db, 'roles')) {
                $row['id'] = Uuid::uuid4()->toString();
            }
            foreach (['created_at', 'updated_at'] as $ts) {
                if (in_array($ts, $fields, true)) {
                    $row[$ts] = date('Y-m-d H:i:s');
                }
            }
            $db->table('roles')->insert($row);
        }

        // ── 2. users.is_active (members can be deactivated) ─
        if (! $db->fieldExists('is_active', 'users')) {
            $db->query('ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1');
        }

        $userId = self::idColumn($db, 'users');

        // ── 3. member_id foreign key on each CRUD table ────
        foreach (self::OWNED_TABLES as $table) {
            if (! $db->tableExists($table)) {
                continue;
            }
            if (! $db->fieldExists('member_id', $table)) {
                $db->query("ALTER TABLE `{$table}` ADD COLUMN `member_id` {$userId} NULL, ADD KEY `idx_{$table}_member` (`member_id`)");
            }
            self::foreignKey($db, $table, 'member_id', 'users', 'id', 'SET NULL');
        }

        // ── 4. many-to-many history pivots ──────────────────
        foreach (self::PIVOTS as $subject => [$pivot, $parent]) {
            if (! $db->tableExists($parent)) {
                continue;
            }
            $parentId = self::idColumn($db, $parent);

            $db->query("CREATE TABLE IF NOT EXISTS `{$pivot}` (
                `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `{$subject}_id` {$parentId} NOT NULL,
                `member_id`    {$userId} NULL,
                `member_name`  VARCHAR(150) NULL,
                `action`       VARCHAR(30) NOT NULL,
                `changes`      TEXT NULL,
                `created_at`   DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_{$pivot}_subject` (`{$subject}_id`),
                KEY `idx_{$pivot}_member` (`member_id`),
                KEY `idx_{$pivot}_action` (`action`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            self::foreignKey($db, $pivot, "{$subject}_id", $parent, 'id', 'CASCADE');
            self::foreignKey($db, $pivot, 'member_id', 'users', 'id', 'SET NULL');
        }

        $db->resetDataCache();
    }

    /** Column definition (type + charset/collation) copied from `$table`.`id`. */
    private static function idColumn($db, string $table): string
    {
        $col = $db->query("SHOW FULL COLUMNS FROM `{$table}` WHERE Field = 'id'")->getRow();
        if (! $col) {
            return 'VARCHAR(36)';
        }

        $type = preg_replace('/\s*auto_increment/i', '', $col->Type);
        if (! empty($col->Collation)) {
            $charset = strstr($col->Collation, '_', true);
            $type   .= " CHARACTER SET {$charset} COLLATE {$col->Collation}";
        }

        return $type;
    }

    private static function isTextId($db, string $table): bool
    {
        $col = $db->query("SHOW COLUMNS FROM `{$table}` WHERE Field = 'id'")->getRow();

        return $col && preg_match('/char|text|binary/i', $col->Type);
    }

    /** Adds the constraint if missing; a mismatch (engine, orphans) is logged, not fatal. */
    private static function foreignKey($db, string $table, string $column, string $refTable, string $refColumn, string $onDelete): void
    {
        $name = substr("fk_{$table}_{$column}", 0, 64);

        $exists = $db->query(
            'SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            [$table, $name]
        )->getRow();
        if ($exists) {
            return;
        }

        try {
            // Orphan values would block the constraint
            if ($onDelete === 'SET NULL') {
                $db->query("UPDATE `{$table}` t LEFT JOIN `{$refTable}` r ON r.`{$refColumn}` = t.`{$column}`
                            SET t.`{$column}` = NULL WHERE t.`{$column}` IS NOT NULL AND r.`{$refColumn}` IS NULL");
            }
            $ok = $db->query("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`)
                              REFERENCES `{$refTable}` (`{$refColumn}`) ON DELETE {$onDelete} ON UPDATE CASCADE");
            if ($ok === false) {
                log_message('warning', "FK {$name} not created: " . json_encode($db->error()));
            }
        } catch (\Throwable $e) {
            log_message('warning', "FK {$name} not created: " . $e->getMessage());
        }
    }
}

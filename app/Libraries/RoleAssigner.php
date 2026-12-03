<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Ramsey\Uuid\Uuid;

/**
 * Inserts a role_user row that fits the live table schema.
 *
 * On production role_user has a CHAR(36) `id` primary key with no default:
 * an insert without an id stores '' and the next one fails with
 * "Duplicate entry '' for key 'role_user.PRIMARY'".
 */
class RoleAssigner
{
    public static function assign(BaseConnection $db, string $userId, string $roleId): void
    {
        $fields = $db->getFieldNames('role_user');
        $row    = ['user_id' => $userId, 'role_id' => $roleId];

        if (in_array('id', $fields, true)) {
            $col = $db->query("SHOW COLUMNS FROM `role_user` WHERE Field = 'id'")->getRow();
            if ($col && preg_match('/char|text|binary/i', $col->Type)) {
                $row['id'] = Uuid::uuid4()->toString();
            }
        }

        foreach (['created_at', 'updated_at'] as $ts) {
            if (in_array($ts, $fields, true)) {
                $row[$ts] = date('Y-m-d H:i:s');
            }
        }

        $db->table('role_user')->insert($row);
    }
}

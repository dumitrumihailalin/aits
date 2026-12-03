<?php

namespace App\Models\Traits;

use Ramsey\Uuid\Uuid;

/**
 * For tables whose `id` column is text (CHAR/VARCHAR) without a default:
 * generates a UUID on insert. Integer (auto-increment) ids are left alone.
 */
trait TextUuidKey
{
    private static array $idIsText = [];

    protected function idIsText(): bool
    {
        if (! array_key_exists($this->table, self::$idIsText)) {
            $isText = false;
            foreach ($this->db->getFieldData($this->table) as $field) {
                if ($field->name === $this->primaryKey) {
                    $isText = (bool) preg_match('/char|text|binary/i', (string) $field->type);
                    break;
                }
            }
            self::$idIsText[$this->table] = $isText;
        }

        return self::$idIsText[$this->table];
    }

    protected function injectUuid(array $data): array
    {
        if (empty($data['data'][$this->primaryKey]) && $this->idIsText()) {
            $data['data'][$this->primaryKey] = Uuid::uuid4()->toString();
        }

        return $data;
    }
}

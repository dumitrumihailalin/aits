<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactMessageModel extends Model
{
    protected $table         = 'contact_messages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name', 'email', 'subject', 'message', 'product_id', 'product_name',
        'locale', 'ip', 'user_agent', 'status', 'is_read',
    ];

    public const STATUSES = ['new', 'replied', 'closed'];

    /**
     * Creates the tables on first use if the migration has not been run
     * (production has no shell access to run `spark migrate`).
     */
    public static function ensureTable(): void
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('contact_messages') && $db->tableExists('contact_message_replies')) {
            return;
        }

        service('migrations')->force(
            APPPATH . 'Database/Migrations/2026-11-23-000002_CreateContactMessagesTables.php',
            'App'
        );
        $db->resetDataCache();
    }
}

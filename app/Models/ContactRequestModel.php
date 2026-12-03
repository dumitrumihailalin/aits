<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactRequestModel extends Model
{
    protected $table         = 'contact_requests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'type', 'company_name', 'cui', 'contact_name', 'email', 'phone',
        'city', 'country', 'modules', 'users_estimate', 'message',
        'locale', 'ip', 'user_agent', 'status', 'admin_notes',
        'user_id', 'ticket_id', 'account_created',
    ];

    /**
     * Modules of the AitsAI ERP package (key => Bootstrap icon), shown on the
     * landing page and ticked in the request form. Older requests may still
     * hold the previous keys (finance, sales, ...); their labels stay in the
     * Landing language files.
     */
    public const MODULES = [
        'auth'         => 'bi-shield-lock',
        'users'        => 'bi-person-plus',
        'permissions'  => 'bi-key',
        'doc_export'   => 'bi-file-earmark-arrow-down',
        'crud'         => 'bi-table',
        'components'   => 'bi-diagram-3',
        'db_sync'      => 'bi-arrow-repeat',
        'offline'      => 'bi-wifi-off',
        'spa'          => 'bi-window-stack',
        'dedicated_db' => 'bi-database',
        'maintenance'  => 'bi-tools',
        'support'      => 'bi-headset',
        'scalability'  => 'bi-arrows-angle-expand',
        'stability'    => 'bi-shield-check',
        'db_export'    => 'bi-database-down',
        'backup'       => 'bi-hdd-stack',
        'ai'           => 'bi-robot',
        'integrations' => 'bi-plug',
    ];

    public const USERS_ESTIMATES = ['1-5', '6-20', '21-50', '51-200', '200+'];

    public const STATUSES = ['new', 'contacted', 'offer', 'won', 'lost'];

    /**
     * Creates the table on first use if the migration has not been run yet
     * (production has no shell access to run `spark migrate`).
     */
    public static function ensureTable(): void
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('contact_requests')) {
            return;
        }

        $runner = service('migrations');
        $runner->force(
            APPPATH . 'Database/Migrations/2026-11-23-000001_CreateContactRequestsTable.php',
            'App'
        );
        $db->resetDataCache();
    }

    public function modulesOf(array $request): array
    {
        $list = json_decode($request['modules'] ?? '[]', true);

        return is_array($list) ? $list : [];
    }
}

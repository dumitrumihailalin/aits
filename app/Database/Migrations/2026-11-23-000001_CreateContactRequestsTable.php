<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Requests sent from the landing page form ("What do you need?").
 * A request may be linked to a customer account and to the support
 * ticket where the conversation with the customer continues.
 */
class CreateContactRequestsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'type'           => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'company'],
            'company_name'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'cui'            => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'contact_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'country'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'modules'        => ['type' => 'TEXT', 'null' => true],
            'users_estimate' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'message'        => ['type' => 'TEXT'],
            'locale'         => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => true],
            'ip'             => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'new'],
            'admin_notes'    => ['type' => 'TEXT', 'null' => true],
            'user_id'        => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'ticket_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'account_created'=> ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addKey('email');
        $this->forge->addKey('created_at');
        $this->forge->createTable('contact_requests', true);
    }

    public function down()
    {
        $this->forge->dropTable('contact_requests', true);
    }
}

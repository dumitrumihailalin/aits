<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Messages sent from the public contact page and the admin replies to them.
 */
class CreateContactMessagesTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'        => ['type' => 'VARCHAR', 'constraint' => 190],
            'subject'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'message'      => ['type' => 'TEXT'],
            'product_id'   => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'product_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'locale'       => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => true],
            'ip'           => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'new'],
            'is_read'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->addKey('email');
        $this->forge->addKey('created_at');
        $this->forge->createTable('contact_messages', true);

        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'contact_message_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'admin_id'           => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'admin_name'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'message'            => ['type' => 'TEXT'],
            'email_sent'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('contact_message_id');
        $this->forge->createTable('contact_message_replies', true);
    }

    public function down()
    {
        $this->forge->dropTable('contact_message_replies', true);
        $this->forge->dropTable('contact_messages', true);
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateVisitsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'ip_hash'    => ['type' => 'CHAR', 'constraint' => 64],
            'page'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'referrer'   => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('created_at', false, false, 'idx_created');
        $this->forge->addKey('page', false, false, 'idx_page');
        $this->forge->createTable('visits', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4']);
    }

    public function down()
    {
        $this->forge->dropTable('visits', true);
    }
}

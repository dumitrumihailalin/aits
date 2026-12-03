<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddYoutubeUrlToProducts extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'youtube_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 512,
                'null'       => true,
                'default'    => null,
                'after'      => 'short_description',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'youtube_url');
    }
}

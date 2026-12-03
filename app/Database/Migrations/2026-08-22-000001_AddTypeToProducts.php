<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTypeToProducts extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['product', 'service'],
                'null'       => false,
                'default'    => 'product',
                'after'      => 'slug',
            ],
        ]);

        $serviceSlugs = [
            'web-services', 'web-pages', 'ai-solutions', 'database-services',
            'it-consulting', 'it-support', 'crm-solutions', 'erp-solutions',
            'online-shop', 'wordpress-development',
        ];

        $this->db->table('products')
                 ->whereIn('slug', $serviceSlugs)
                 ->update(['type' => 'service']);
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'type');
    }
}

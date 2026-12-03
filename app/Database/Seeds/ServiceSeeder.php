<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Ramsey\Uuid\Uuid;

class ServiceSeeder extends Seeder
{
    // Alin Admin — same account that owns the existing live products, used so these
    // show up in Admin > Products alongside them for editing.
    private const OWNER_USER_ID = '35390a9b-7c2a-46a2-a095-fbd89eeb328f';

    public function run()
    {
        $services = [
            [
                'name'              => 'Web Services',
                'slug'              => 'web-services',
                'type'              => 'service',
                'short_description' => 'End-to-end web development for businesses of any size.',
                'description'       => 'Custom web application development, from planning to launch — built to your business requirements and maintained over time.',
                'price'             => 499.00,
                'price_label'       => 'once',
                'icon'              => 'bi-globe2',
                'color'             => '#4f46e5',
                'is_active'         => 1,
                'is_featured'       => 1,
                'sort_order'        => 7,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'Web Pages & Websites',
                'slug'              => 'web-pages',
                'type'              => 'service',
                'short_description' => 'Beautiful, fast websites that represent your brand.',
                'description'       => 'Design and build of business websites and landing pages — responsive, SEO-friendly, and ready to convert visitors.',
                'price'             => 299.00,
                'price_label'       => 'once',
                'icon'              => 'bi-window',
                'color'             => '#4338ca',
                'is_active'         => 1,
                'is_featured'       => 1,
                'sort_order'        => 8,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'AI Solutions',
                'slug'              => 'ai-solutions',
                'type'              => 'service',
                'short_description' => 'Practical AI integrations that save your team time.',
                'description'       => 'AI-powered automation, chatbots and data tools tailored to your workflows and existing systems.',
                'price'             => 599.00,
                'price_label'       => 'once',
                'icon'              => 'bi-cpu',
                'color'             => '#6366f1',
                'is_active'         => 1,
                'is_featured'       => 1,
                'sort_order'        => 9,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'Database Services',
                'slug'              => 'database-services',
                'type'              => 'service',
                'short_description' => 'Reliable, well-structured databases for your applications.',
                'description'       => 'Database design, migration, optimization and ongoing management for applications of any scale.',
                'price'             => 349.00,
                'price_label'       => 'once',
                'icon'              => 'bi-database-fill',
                'color'             => '#4f46e5',
                'is_active'         => 1,
                'is_featured'       => 0,
                'sort_order'        => 10,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'IT Consulting',
                'slug'              => 'it-consulting',
                'type'              => 'service',
                'short_description' => 'Expert guidance for your technology decisions.',
                'description'       => 'Independent IT consulting covering architecture, tooling, security and digital strategy.',
                'price'             => 199.00,
                'price_label'       => 'once',
                'icon'              => 'bi-lightbulb-fill',
                'color'             => '#4338ca',
                'is_active'         => 1,
                'is_featured'       => 0,
                'sort_order'        => 11,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'IT Support',
                'slug'              => 'it-support',
                'type'              => 'service',
                'short_description' => 'Dependable IT support whenever you need it.',
                'description'       => 'Ongoing technical support with priority tickets, remote assistance and proactive monitoring.',
                'price'             => 49.99,
                'price_label'       => 'month',
                'icon'              => 'bi-headset',
                'color'             => '#6366f1',
                'is_active'         => 1,
                'is_featured'       => 1,
                'sort_order'        => 12,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'CRM Solutions',
                'slug'              => 'crm-solutions',
                'type'              => 'service',
                'short_description' => 'Manage your customers, leads and sales in one place.',
                'description'       => 'CRM setup and customization with contact management, pipeline tracking and reporting.',
                'price'             => 89.99,
                'price_label'       => 'month',
                'icon'              => 'bi-person-lines-fill',
                'color'             => '#4f46e5',
                'is_active'         => 1,
                'is_featured'       => 0,
                'sort_order'        => 13,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'ERP Solutions',
                'slug'              => 'erp-solutions',
                'type'              => 'service',
                'short_description' => 'Bring your operations, inventory and finances together.',
                'description'       => 'ERP implementation and integration covering inventory, finance and operations in a single system.',
                'price'             => 149.99,
                'price_label'       => 'month',
                'icon'              => 'bi-diagram-3-fill',
                'color'             => '#4338ca',
                'is_active'         => 1,
                'is_featured'       => 0,
                'sort_order'        => 14,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'Online Shop',
                'slug'              => 'online-shop',
                'type'              => 'service',
                'short_description' => 'Sell online with a store built to grow with you.',
                'description'       => 'E-commerce store setup with product catalog, payments and order management.',
                'price'             => 699.00,
                'price_label'       => 'once',
                'icon'              => 'bi-shop',
                'color'             => '#6366f1',
                'is_active'         => 1,
                'is_featured'       => 0,
                'sort_order'        => 15,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
            [
                'name'              => 'WordPress Development',
                'slug'              => 'wordpress-development',
                'type'              => 'service',
                'short_description' => 'Custom WordPress sites, themes and plugins.',
                'description'       => 'WordPress site builds, theme customization, plugin development and ongoing maintenance.',
                'price'             => 249.00,
                'price_label'       => 'once',
                'icon'              => 'bi-wordpress',
                'color'             => '#4f46e5',
                'is_active'         => 1,
                'is_featured'       => 0,
                'sort_order'        => 16,
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ],
        ];

        foreach ($services as $service) {
            $exists = $this->db->table('products')
                               ->where('slug', $service['slug'])
                               ->get()->getRow();
            if (! $exists) {
                $service['id']         = Uuid::uuid4()->toString();
                $service['user_id']    = self::OWNER_USER_ID;
                $service['base_price'] = $service['price'];
                $this->db->table('products')->insert($service);
                echo "Service inserted: {$service['name']}\n";
            } else {
                echo "Service already exists: {$service['name']}, skipping.\n";
            }
        }
    }
}

<?php

namespace App\Models;

use CodeIgniter\Model;
use Ramsey\Uuid\Uuid;

class InvoiceItemModel extends Model
{
    protected $table            = 'order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id', 'order_id', 'product_id', 'quantity', 'unit_price', 'total_price',
        'created_at',
    ];

    public function getByInvoice(string $invoiceId): array
    {
        // Module subscriptions name the module on the line (product — module).
        new \App\Libraries\Subscriptions($this->db); // makes sure order_items.product_feature_id exists
        $builder = $this->db->table('order_items oi');
        if ($this->db->fieldExists('product_feature_id', 'order_items')) {
            $builder->select("oi.*, IF(pf.id IS NULL, p.name, CONCAT(p.name, ' — ', pf.name)) AS product_name, COALESCE(pf.description, p.short_description) AS description", false)
                ->join('product_features pf', 'pf.id = oi.product_feature_id', 'left');
        } else {
            $builder->select('oi.*, p.name AS product_name, p.short_description AS description');
        }

        return $builder
            ->join('products p', 'p.id = oi.product_id', 'left')
            ->join('orders o', 'o.id = oi.order_id', 'inner')
            ->join('invoices inv', 'inv.invoice_number = o.order_number', 'inner')
            ->where('inv.id', $invoiceId)
            ->get()
            ->getResultArray();
    }

    public function insertItems(string $invoiceId, array $items): void
    {
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                'id'         => Uuid::uuid4()->toString(),
                'order_id'   => $invoiceId,
                'product_id' => $item['product_id'] ?? null,
                'quantity'   => (int) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
                'total_price'=> (int) $item['quantity'] * (float) $item['unit_price'],
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }
        $this->insertBatch($rows);
    }
}

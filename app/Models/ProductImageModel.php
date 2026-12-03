<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductImageModel extends Model
{
    protected $table            = 'product_images';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'product_id', 'filename', 'is_primary', 'sort_order', 'created_at',
    ];

    protected $beforeInsert = ['setCreatedAt'];

    protected function setCreatedAt(array $data): array
    {
        $data['data']['created_at'] = date('Y-m-d H:i:s');
        return $data;
    }

    public function getByProduct(string $productId): array
    {
        return $this->where('product_id', $productId)
                    ->orderBy('is_primary', 'DESC')
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }

    public function getPrimary(string $productId): ?array
    {
        return $this->where('product_id', $productId)
                    ->where('is_primary', 1)
                    ->first()
            ?? $this->where('product_id', $productId)
                    ->orderBy('sort_order', 'ASC')
                    ->first();
    }

    public function getPrimariesForProducts(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $rows = $this->whereIn('product_id', $productIds)
                     ->where('is_primary', 1)
                     ->findAll();

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['product_id']] = $row;
        }
        return $indexed;
    }
}

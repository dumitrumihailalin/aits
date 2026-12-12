<?php

namespace App\Libraries;

use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use Ramsey\Uuid\Uuid;

/**
 * Module subscriptions: customers pick the active modules (product_features); core modules (authentication) are always included.
 * Subscribing issues an unpaid invoice and pending rows in
 * user_product_features; marking the invoice paid activates them for one
 * period (month, or year when the module's subscription_type says so).
 */
class Subscriptions
{
    // user_product_features.status is enum('paid','unpaid'): unpaid = waiting for payment, paid = running
    public const PENDING = 'unpaid';
    public const ACTIVE  = 'paid';

    /** Subscription lengths the customer can choose, in months. */
    public const PERIODS = [1, 3, 6, 12];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
        $this->ensureSchema();
    }

    /** Production has no shell for migrations: add the link columns on first use. */
    private function ensureSchema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $forge = \Config\Database::forge($this->db);

        if (! $this->db->tableExists('user_product_features')) {
            $forge->addField([
                'id'                 => ['type' => 'CHAR', 'constraint' => 36],
                'user_id'            => ['type' => 'CHAR', 'constraint' => 36],
                'product_feature_id' => ['type' => 'CHAR', 'constraint' => 36],
                'activated_at'       => ['type' => 'DATETIME', 'null' => true],
                'expires_at'         => ['type' => 'DATETIME', 'null' => true],
                'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addKey('user_id');
            $forge->createTable('user_product_features', true);
        }
        if (! $this->db->fieldExists('invoice_id', 'user_product_features')) {
            $forge->addColumn('user_product_features', ['invoice_id' => ['type' => 'CHAR', 'constraint' => 36, 'null' => true]]);
        }
        if (! $this->db->fieldExists('months', 'user_product_features')) {
            $forge->addColumn('user_product_features', ['months' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1]]);
        }
        if ($this->db->tableExists('order_items') && ! $this->db->fieldExists('product_feature_id', 'order_items')) {
            $forge->addColumn('order_items', ['product_feature_id' => ['type' => 'CHAR', 'constraint' => 36, 'null' => true]]);
        }
        $this->db->resetDataCache(); // field lists cached before the columns were added
        $done = true;
    }

    /** Core modules are part of every subscription and cannot be unticked. */
    public static function isCore(array $module): bool
    {
        $type = strtolower(trim((string) ($module['module_type'] ?? '')));

        return in_array($type, ['core', 'default', 'required', 'auth'], true)
            || preg_match('/autentific|authenti|login/i', (string) ($module['name'] ?? '')) === 1;
    }

    public static function isYearly(array $module): bool
    {
        return preg_match('/year|annual|anual|an\b/i', (string) ($module['subscription_type'] ?? '')) === 1;
    }

    /**
     * Active products that have active modules, each with its modules (core first).
     *
     * @return list<array{product: array, modules: list<array>}>
     */
    public function catalog(): array
    {
        $this->seedAitsModules();

        $rows = $this->db->table('product_features f')
            ->select('f.*, p.name AS product_name, p.icon AS product_icon, p.color AS product_color, p.sort_order AS product_sort')
            ->join('products p', 'p.id = f.product_id')
            // A module is offered when the module itself is active; the product flag only
            // controls the public product pages, which are no longer listed.
            ->where('f.is_active', 1)
            ->orderBy('p.sort_order', 'ASC')
            ->orderBy('f.name', 'ASC')
            ->get()->getResultArray();

        $groups = [];
        foreach ($rows as $r) {
            $r['is_core'] = self::isCore($r);
            $r['priced']  = (float) $r['price'] > 0; // unpriced: shown, but cannot be subscribed yet
            [$r['label'], $r['label_desc']] = self::labels($r);
            $groups[$r['product_id']] ??= ['product' => ['id' => $r['product_id'], 'name' => $r['product_name'], 'icon' => $r['product_icon'], 'color' => $r['product_color']], 'modules' => []];
            $groups[$r['product_id']]['modules'][] = $r;
        }
        foreach ($groups as &$g) {
            usort($g['modules'], static fn ($a, $b) => [$b['is_core'], $a['name']] <=> [$a['is_core'], $b['name']]);
        }

        return array_values($groups);
    }

    /** @return array<string, array> module id => the customer's current (active or pending) row */
    public function userModules(string $userId): array
    {
        $rows = $this->db->table('user_product_features upf')
            ->select('upf.*, inv.invoice_number, inv.status AS invoice_status')
            ->join('invoices inv', 'inv.id = upf.invoice_id', 'left')
            ->where('upf.user_id', $userId)
            ->whereIn('upf.status', [self::ACTIVE, self::PENDING])
            ->orderBy('upf.created_at', 'ASC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            if ($r['status'] === self::ACTIVE && $r['expires_at'] && strtotime($r['expires_at']) < time()) {
                continue; // lapsed: can be subscribed again
            }
            if (! isset($out[$r['product_feature_id']]) || $r['status'] === self::ACTIVE) {
                $out[$r['product_feature_id']] = $r;
            }
        }

        return $out;
    }

    /**
     * Subscribes the customer for $months months to the chosen modules plus
     * every core module they do not have yet. Lines bill price × months;
     * modules without a price go on the invoice at 0 for the admin to price.
     * Returns the new invoice, or null if nothing new.
     *
     * @param list<string> $moduleIds
     * @return array{id: string, number: string, total: float, months: int, modules: list<array>}|null
     */
    public function subscribe(string $userId, array $moduleIds, int $months = 1): ?array
    {
        $months  = in_array($months, self::PERIODS, true) ? $months : 1;
        $owned   = $this->userModules($userId);
        $chosen  = [];
        foreach ($this->catalog() as $group) {
            foreach ($group['modules'] as $m) {
                if (isset($owned[$m['id']])) {
                    continue;
                }
                if ($m['is_core'] || in_array($m['id'], $moduleIds, true)) {
                    $chosen[] = $m;
                }
            }
        }
        if ($chosen === []) {
            return null;
        }

        $total = array_sum(array_map(static fn ($m) => (float) $m['price'] * $months, $chosen));
        $year  = date('Y');
        $count = $this->db->table('invoices')->like('invoice_number', "AITS-{$year}-", 'after')->countAllResults();
        do {
            $number = 'AITS-' . $year . '-' . str_pad((string) ++$count, 3, '0', STR_PAD_LEFT);
        } while ($this->db->table('invoices')->where('invoice_number', $number)->countAllResults() > 0
              || $this->db->table('orders')->where('order_number', $number)->countAllResults() > 0);

        $now       = date('Y-m-d H:i:s');
        $orderId   = Uuid::uuid4()->toString();
        $invoiceId = Uuid::uuid4()->toString();

        $this->db->transStart();

        $this->db->table('orders')->insert([
            'id' => $orderId, 'user_id' => $userId, 'order_number' => $number, 'total_amount' => $total,
            'status' => 'pending', 'notes' => 'Module subscription', 'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ($chosen as $m) {
            $this->db->table('order_items')->insert([
                'id' => Uuid::uuid4()->toString(), 'order_id' => $orderId, 'product_id' => $m['product_id'],
                'product_feature_id' => $m['id'], 'quantity' => $months, 'unit_price' => (float) $m['price'],
                'total_price' => (float) $m['price'] * $months, 'created_at' => $now,
            ]);
        }
        $this->db->table('invoices')->insert([
            'id' => $invoiceId, 'user_id' => $userId, 'invoice_number' => $number, 'amount' => $total,
            'total_amount' => $total, 'status' => 'unpaid', 'is_read' => 0, 'issue_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime('+14 days')),
            'description' => 'Subscription ' . $months . ' month(s): ' . implode(', ', array_column($chosen, 'name'))
                . (array_filter($chosen, static fn ($m) => ! $m['priced']) ? ' — some modules have no price yet' : ''),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        // One row per customer and module (unique key): a lapsed module is renewed in place.
        foreach ($chosen as $m) {
            $row = ['invoice_id' => $invoiceId, 'months' => $months, 'status' => self::PENDING, 'is_active' => 0, 'activated_at' => null, 'expires_at' => null, 'updated_at' => $now];
            $existing = $this->db->table('user_product_features')->where('user_id', $userId)->where('product_feature_id', $m['id'])->get()->getRow();
            if ($existing) {
                $this->db->table('user_product_features')->where('id', $existing->id)->update($row);
            } else {
                $this->db->table('user_product_features')->insert($row + ['id' => Uuid::uuid4()->toString(), 'user_id' => $userId, 'product_feature_id' => $m['id'], 'created_at' => $now]);
            }
        }

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Subscription failed: ' . json_encode($this->db->error()));
        }

        return ['id' => $invoiceId, 'number' => $number, 'total' => $total, 'months' => $months, 'modules' => $chosen];
    }

    /**
     * Name and description in the visitor's language for the AitsAI modules
     * (module_type = landing-page key), else what the admin typed.
     *
     * @return array{0: string, 1: string}
     */
    public static function labels(array $module): array
    {
        $key = (string) ($module['module_type'] ?? '');
        if ($key !== '' && array_key_exists($key, \App\Models\ContactRequestModel::MODULES)) {
            return [lang('Landing.mod_' . $key), lang('Landing.mod_' . $key . '_d')];
        }

        return [(string) $module['name'], strip_tags((string) ($module['description'] ?? ''))];
    }

    /**
     * Creates the "AitsAI ERP" product with the 18 package modules (the ones
     * on the landing page), priced 0 and therefore hidden until the admin sets
     * a price in Admin → Features. Runs once: only while the product is missing.
     */
    public function seedAitsModules(): void
    {
        if ($this->db->table('products')->where('slug', 'aitsai-erp')->countAllResults() > 0) {
            return;
        }
        $owner = $this->db->table('role_user ru')->select('ru.user_id')
            ->join('roles r', 'r.id = ru.role_id')->where('r.slug !=', 'customer')
            ->orderBy('ru.created_at', 'ASC')->get()->getRow();
        if (! $owner) {
            return;
        }

        $now       = date('Y-m-d H:i:s');
        $productId = Uuid::uuid4()->toString();
        $this->db->table('products')->insert([
            'id' => $productId, 'user_id' => $owner->user_id, 'name' => 'AitsAI ERP', 'slug' => 'aitsai-erp',
            'type' => 'product', 'short_description' => lang('Landing.mod_subtitle', [], 'ro'),
            'price_label' => 'month', 'icon' => 'bi-grid-3x3-gap', 'color' => '#2898D0',
            'is_active' => 0, 'sort_order' => -1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach (array_keys(\App\Models\ContactRequestModel::MODULES) as $key) {
            $this->db->table('product_features')->insert([
                'id' => Uuid::uuid4()->toString(), 'product_id' => $productId,
                'name' => lang('Landing.mod_' . $key, [], 'ro'), 'description' => lang('Landing.mod_' . $key . '_d', [], 'ro'),
                'price' => 0, 'subscription_type' => 'monthly', 'module_type' => $key, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /** Invoice paid: its modules run from today for the months the customer chose. */
    public function activateInvoice(string $invoiceId): int
    {
        $rows = $this->db->table('user_product_features upf')
            ->select('upf.id, upf.months')
            ->join('product_features f', 'f.id = upf.product_feature_id', 'left')
            ->where('upf.invoice_id', $invoiceId)
            ->get()->getResultArray();

        foreach ($rows as $r) {
            $this->db->table('user_product_features')->where('id', $r['id'])->update([
                'status' => self::ACTIVE, 'is_active' => 1, 'activated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+' . max(1, (int) $r['months']) . ' month')),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return count($rows);
    }

    /** Invoice back to unpaid: its modules wait for payment again. */
    public function suspendInvoice(string $invoiceId): void
    {
        $this->db->table('user_product_features')->where('invoice_id', $invoiceId)->update([
            'status' => self::PENDING, 'is_active' => 0, 'activated_at' => null, 'expires_at' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
    /** Invoice deleted: its modules are released (the customer can pick them again). */
    public function cancelInvoice(string $invoiceId): void
    {
        $this->db->table('user_product_features')->where('invoice_id', $invoiceId)->delete();
    }
}

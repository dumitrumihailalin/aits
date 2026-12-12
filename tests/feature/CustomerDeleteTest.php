<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

/**
 * Deleting a customer from the admin removes their invoices, tickets and
 * role, and unlinks (but keeps) their landing-page requests.
 *
 * Needs a MySQL copy of the schema (no data) in the "tests" group, e.g. a
 * database "aits_test", passed as database.tests.* environment variables.
 */
final class CustomerDeleteTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    private string $userId;
    private string $ticketId;
    private string $invoiceId;
    private string $productId;
    private string $orderId;

    private static function uuid(): string
    {
        $h = bin2hex(random_bytes(16));

        return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-4' . substr($h, 13, 3) . '-a' . substr($h, 17, 3) . '-' . substr($h, 20, 12);
    }

    private function makeUser(string $roleSlug): string
    {
        $db  = db_connect();
        $id  = self::uuid();
        $now = date('Y-m-d H:i:s');
        $db->table('users')->insert([
            'id' => $id, 'name' => 'Delete Test', 'email' => 'delete-test-' . substr($id, 0, 8) . '@example.com',
            'password' => 'x', 'company_name' => 'Test SRL', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $role = $db->table('roles')->where('slug', $roleSlug)->get()->getRow();
        \App\Libraries\RoleAssigner::assign($db, $id, (string) $role->id);

        return $id;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $this->userId    = $this->makeUser('customer');
        $this->ticketId  = self::uuid();
        $this->invoiceId = self::uuid();

        $db->table('support_tickets')->insert(['id' => $this->ticketId, 'user_id' => $this->userId, 'subject' => 's', 'description' => 'd', 'created_at' => $now]);
        $db->table('ticket_replies')->insert(['id' => self::uuid(), 'support_ticket_id' => $this->ticketId, 'user_id' => $this->userId, 'message' => 'm', 'created_at' => $now]);
        $db->table('invoices')->insert(['id' => $this->invoiceId, 'user_id' => $this->userId, 'invoice_number' => 'T-' . substr($this->invoiceId, 0, 8), 'created_at' => $now]);
        $this->productId = self::uuid();
        $this->orderId   = self::uuid();
        $admin           = $this->makeUser($db->table('roles')->where('slug !=', 'customer')->get()->getRow()->slug);
        $db->table('products')->insert(['id' => $this->productId, 'user_id' => $admin, 'name' => 'ERP', 'slug' => 'erp-' . substr($this->productId, 0, 8)]);
        // invoice lines: an order with the invoice number (placed by the admin, so user_id is not the customer)
        $db->table('orders')->insert(['id' => $this->orderId, 'user_id' => $admin, 'order_number' => 'T-' . substr($this->invoiceId, 0, 8), 'total_amount' => 10]);
        $db->table('order_items')->insert(['id' => self::uuid(), 'order_id' => $this->orderId, 'product_id' => $this->productId, 'quantity' => 1, 'unit_price' => 10, 'total_price' => 10]);

        \App\Models\ContactRequestModel::ensureTable();
        $db->table('contact_requests')->insert([
            'type' => 'company', 'company_name' => 'Test SRL', 'contact_name' => 'Delete Test', 'city' => 'Iasi',
            'message' => 'test message', 'status' => 'new', 'user_id' => $this->userId, 'ticket_id' => 1, 'created_at' => $now,
        ]);
    }

    public function testDeleteRemovesCustomerAndTheirData(): void
    {
        $result = $this->controller(\App\Controllers\Admin\Customers::class)->execute('delete', $this->userId);

        $this->assertTrue($result->isRedirect());
        $this->assertStringContainsString('deleted, with 1 invoice(s) and 1 ticket(s)', (string) session()->getFlashdata('success'));

        $db = db_connect();
        $this->assertSame(0, $db->table('users')->where('id', $this->userId)->countAllResults());
        $this->assertSame(0, $db->table('role_user')->where('user_id', $this->userId)->countAllResults());
        $this->assertSame(0, $db->table('support_tickets')->where('id', $this->ticketId)->countAllResults());
        $this->assertSame(0, $db->table('ticket_replies')->where('support_ticket_id', $this->ticketId)->countAllResults());
        $this->assertSame(0, $db->table('invoices')->where('id', $this->invoiceId)->countAllResults());
        $this->assertSame(0, $db->table('orders')->where('id', $this->orderId)->countAllResults());
        $this->assertSame(0, $db->table('order_items')->where('order_id', $this->orderId)->countAllResults());
        $this->assertSame(1, $db->table('products')->where('id', $this->productId)->countAllResults(), 'catalogue product stays');

        $lead = $db->table('contact_requests')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNull($lead['user_id'], 'the landing-page request is kept, unlinked');
        $this->assertNull($lead['ticket_id']);
    }

    public function testStaffAccountIsNotDeleted(): void
    {
        $staffSlug = db_connect()->table('roles')->where('slug !=', 'customer')->get()->getRow()->slug;
        $staffId   = $this->makeUser($staffSlug);

        $this->controller(\App\Controllers\Admin\Customers::class)->execute('delete', $staffId);

        $this->assertSame('Customer not found.', session()->getFlashdata('error'));
        $this->assertSame(1, db_connect()->table('users')->where('id', $staffId)->countAllResults());
    }

    public function testCustomerOwningProductsIsNotDeleted(): void
    {
        $db = db_connect();
        $db->table('products')->insert(['id' => self::uuid(), 'user_id' => $this->userId, 'name' => 'P', 'slug' => 'p-' . substr($this->userId, 0, 8)]);

        $this->controller(\App\Controllers\Admin\Customers::class)->execute('delete', $this->userId);

        $this->assertStringContainsString('owns products', (string) session()->getFlashdata('error'));
        $this->assertSame(1, $db->table('users')->where('id', $this->userId)->countAllResults());
    }
}

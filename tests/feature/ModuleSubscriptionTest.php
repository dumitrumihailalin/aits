<?php

use App\Libraries\Subscriptions;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * My products: modules of active products as subscriptions; authentication
 * always included; paying the invoice activates the modules.
 * Needs the aits_test MySQL schema copy (see CustomerDeleteTest).
 */
final class ModuleSubscriptionTest extends CIUnitTestCase
{
    private string $userId;
    private string $productId;
    private array $mod = [];

    private static function uuid(): string
    {
        $h = bin2hex(random_bytes(16));

        return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-4' . substr($h, 13, 3) . '-a' . substr($h, 17, 3) . '-' . substr($h, 20, 12);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $db = db_connect();
        new Subscriptions($db); // adds the link columns
        $db->query('SET FOREIGN_KEY_CHECKS=0');
        foreach (['user_product_features', 'order_items', 'orders', 'invoices', 'product_features', 'products'] as $t) {
            $db->table($t)->truncate();
        }
        $db->query('SET FOREIGN_KEY_CHECKS=1');

        $this->userId = self::uuid();
        $db->table('users')->insert(['id' => $this->userId, 'name' => 'Sub Test', 'email' => 'sub-' . substr($this->userId, 0, 8) . '@example.com', 'password' => 'x']);

        $db->table('products')->insert(['id' => self::uuid(), 'user_id' => $this->userId, 'name' => 'placeholder', 'slug' => 'aitsai-erp', 'is_active' => 0]);

        $this->productId = self::uuid();
        $db->table('products')->insert(['id' => $this->productId, 'user_id' => $this->userId, 'name' => 'ERP for companies', 'slug' => 'erp-' . substr($this->productId, 0, 6), 'is_active' => 1]);
        $hidden = self::uuid();
        $db->table('products')->insert(['id' => $hidden, 'user_id' => $this->userId, 'name' => 'Old', 'slug' => 'old-' . substr($hidden, 0, 6), 'is_active' => 0]);

        foreach ([
            'auth'      => ['autentificare', 435, null, $this->productId, 1],
            'stock'     => ['Stocuri', 100, 'monthly', $this->productId, 1],
            'hr'        => ['Resurse umane', 1200, 'yearly', $this->productId, 1],
            'off'       => ['Dezactivat', 50, null, $this->productId, 0],
            'otherprod' => ['Ascuns', 70, null, $hidden, 1],
        ] as $key => [$name, $price, $type, $pid, $active]) {
            $this->mod[$key] = self::uuid();
            $db->table('product_features')->insert(['id' => $this->mod[$key], 'product_id' => $pid, 'name' => $name, 'price' => $price, 'subscription_type' => $type, 'is_active' => $active]);
        }
    }

    public function testCatalogListsActiveModulesWithAuthenticationFirstAndCore(): void
    {
        $catalog = (new Subscriptions())->catalog();

        $names = array_column(array_column($catalog, 'product'), 'name');
        $this->assertContains('Old', $names, 'modules of inactive products are offered too');
        $catalog = array_values(array_filter($catalog, fn ($g) => $g['product']['id'] === $this->productId));
        $names = array_column($catalog[0]['modules'], 'name');
        $this->assertSame(['autentificare', 'Resurse umane', 'Stocuri'], $names);
        $this->assertTrue($catalog[0]['modules'][0]['is_core']);
        $this->assertFalse($catalog[0]['modules'][2]['is_core']);
    }

    public function testSubscribeAlwaysAddsAuthenticationAndInvoicesTheModules(): void
    {
        $subs    = new Subscriptions();
        $invoice = $subs->subscribe($this->userId, [$this->mod['stock'], $this->mod['off'], $this->mod['otherprod']]);

        $this->assertNotNull($invoice);
        $this->assertEqualsCanonicalizing(['autentificare', 'Stocuri', 'Ascuns'], array_column($invoice['modules'], 'name'), 'active modules (any product) + core; inactive module ignored');
        $this->assertEqualsWithDelta(605.0, $invoice['total'], 0.001);

        $db  = db_connect();
        $inv = $db->table('invoices')->where('id', $invoice['id'])->get()->getRowArray();
        $this->assertSame('unpaid', $inv['status']);

        $lines = (new \App\Models\InvoiceItemModel())->getByInvoice($invoice['id']);
        $this->assertEqualsCanonicalizing(['ERP for companies — autentificare', 'ERP for companies — Stocuri', 'Old — Ascuns'], array_column($lines, 'product_name'));

        $owned = $subs->userModules($this->userId);
        $this->assertSame([Subscriptions::PENDING, Subscriptions::PENDING, Subscriptions::PENDING], array_values(array_column($owned, 'status')));

        // Second subscription only bills what is new; nothing new → null
        $second = $subs->subscribe($this->userId, [$this->mod['stock'], $this->mod['hr']]);
        $this->assertSame(['Resurse umane'], array_column($second['modules'], 'name'));
        $this->assertNull($subs->subscribe($this->userId, [$this->mod['stock']]));
    }

    public function testPayingActivatesForOnePeriodAndUnpayingSuspends(): void
    {
        $subs    = new Subscriptions();
        $invoice = $subs->subscribe($this->userId, [$this->mod['hr']]);

        $this->assertSame(2, $subs->activateInvoice($invoice['id']));
        $owned = $subs->userModules($this->userId);
        $this->assertSame(Subscriptions::ACTIVE, $owned[$this->mod['auth']]['status']);
        $this->assertSame(date('Y-m-d', strtotime('+1 month')), substr($owned[$this->mod['auth']]['expires_at'], 0, 10));
        $this->assertSame(date('Y-m-d', strtotime('+1 month')), substr($owned[$this->mod['hr']]['expires_at'], 0, 10));

        $subs->suspendInvoice($invoice['id']);
        $this->assertSame(Subscriptions::PENDING, $subs->userModules($this->userId)[$this->mod['hr']]['status']);

        $subs->cancelInvoice($invoice['id']);
        $this->assertSame([], $subs->userModules($this->userId), 'deleted invoice releases the modules');
    }

    public function testExpiredModuleCanBeSubscribedAgain(): void
    {
        $subs    = new Subscriptions();
        $invoice = $subs->subscribe($this->userId, []);
        $subs->activateInvoice($invoice['id']);
        db_connect()->table('user_product_features')->where('invoice_id', $invoice['id'])->update(['expires_at' => '2020-01-01 00:00:00']);

        $renewal = $subs->subscribe($this->userId, []);
        $this->assertSame(['autentificare'], array_column($renewal['modules'], 'name'));
    }

    public function testAitsModulesAreSeededOnceHiddenUntilPricedAndTranslated(): void
    {
        $db    = db_connect();
        $staff = self::uuid();
        $db->table('users')->insert(['id' => $staff, 'name' => 'Admin', 'email' => 'adm-' . substr($staff, 0, 8) . '@example.com', 'password' => 'x', 'created_at' => '2000-01-01 00:00:00']);
        \App\Libraries\RoleAssigner::assign($db, $staff, (string) $db->table('roles')->where('slug !=', 'customer')->get()->getRow()->id);

        $db->table('products')->where('slug', 'aitsai-erp')->delete();
        $subs   = new Subscriptions();
        $before = $subs->catalog();
        $subs->catalog(); // second call must not seed again

        $product = $db->table('products')->where('slug', 'aitsai-erp')->get()->getRowArray();
        $this->assertNotNull($product);
        $this->assertSame(18, $db->table('product_features')->where('product_id', $product['id'])->countAllResults());
        $this->assertSame(1, $db->table('products')->where('slug', 'aitsai-erp')->countAllResults());
        $seeded = array_values(array_filter($before, static fn ($g) => $g['product']['name'] === 'AitsAI ERP'))[0];
        $this->assertCount(18, $seeded['modules'], 'unpriced modules are shown');
        $this->assertFalse($seeded['modules'][0]['priced']);
        $html = view('customer/products/index', ['title' => 'x', 'catalog' => [$seeded], 'owned' => []]);
        $this->assertStringContainsString(lang('Customer.subs_price_soon'), $html);
        $this->assertDoesNotMatchRegularExpression('/value="' . $seeded['modules'][1]['id'] . '"[^>]*disabled/s', $html, 'unpriced modules can be ticked');
        $invoice = $subs->subscribe($this->userId, array_column($seeded['modules'], 'id'));
        $this->assertCount(18, array_intersect(array_column($invoice['modules'], 'id'), array_column($seeded['modules'], 'id')), 'unpriced modules go on the invoice at 0');
        $subs->cancelInvoice($invoice['id']);

        $db->table('product_features')->where('product_id', $product['id'])->whereIn('module_type', ['auth', 'backup'])->update(['price' => 25]);
        $group = array_values(array_filter($subs->catalog(), static fn ($g) => $g['product']['name'] === 'AitsAI ERP'))[0];

        $this->assertCount(18, $group['modules']);
        $this->assertTrue($group['modules'][0]['priced']);
        $this->assertSame('auth', $group['modules'][0]['module_type']);
        $this->assertTrue($group['modules'][0]['is_core'], 'auth module is always included');
        $backup = array_values(array_filter($group['modules'], static fn ($m) => $m['module_type'] === 'backup'))[0];
        $this->assertSame(lang('Landing.mod_backup'), $backup['label']);
        $this->assertTrue($backup['priced']);
    }

    public function testMonthsMultiplyThePriceAndSetTheActivePeriod(): void
    {
        $subs    = new Subscriptions();
        $invoice = $subs->subscribe($this->userId, [$this->mod['stock']], 6);

        $this->assertSame(6, $invoice['months']);
        $this->assertEqualsWithDelta((435 + 100) * 6, $invoice['total'], 0.001);
        $lines = (new \App\Models\InvoiceItemModel())->getByInvoice($invoice['id']);
        $this->assertSame([6, 6], array_map('intval', array_column($lines, 'quantity')));

        $subs->activateInvoice($invoice['id']);
        $this->assertSame(date('Y-m-d', strtotime('+6 month')), substr($subs->userModules($this->userId)[$this->mod['stock']]['expires_at'], 0, 10));

        $this->assertSame(1, $subs->subscribe($this->userId, [$this->mod['hr']], 7)['months'], 'unknown period falls back to 1 month');
    }

    public function testPageShowsModulesAndCoreIsLocked(): void
    {
        $subs = new Subscriptions();
        $html = view('customer/products/index', ['title' => 'x', 'catalog' => $subs->catalog(), 'owned' => []]);

        $this->assertStringContainsString('Resurse umane', $html);
        $this->assertMatchesRegularExpression('/value="' . $this->mod['auth'] . '"[^>]*checked[^>]*disabled/s', $html);
        $this->assertStringNotContainsString('Dezactivat', $html);
        $this->assertStringContainsString('my-products/subscribe', $html);
        $this->assertStringContainsString('name="months"', $html);
    }
}

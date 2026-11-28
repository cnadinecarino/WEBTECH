<?php

use App\Services\SaleService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/** @internal */
final class PosFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $namespace = 'App';
    protected $basePath = APPPATH . 'Database';
    protected $DBGroup = 'tests';
    private int $staffId;
    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['url', 'form', 'cafe']);
        $this->db->table('users')->insert(['username' => 'testadmin', 'full_name' => 'Test Admin', 'password' => password_hash('A-test-password-2026', PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'auth_version' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        $this->staffId = (int) $this->db->insertID();
        $this->db->table('products')->insert(['name' => 'Cafe Mocha', 'price' => '130.00', 'stock_quantity' => 5, 'category' => 'Signature coffee', 'variant' => '12 oz hot / iced', 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s')]);
        $this->productId = (int) $this->db->insertID();
    }

    private function formKey(): string
    {
        $key = bin2hex(random_bytes(32));
        session()->set('sale_nonces', array_merge((array) session('sale_nonces'), [$key]));
        return $key;
    }

    public function testWalkInSaleDecrementsStockAndStoresServerPrice(): void
    {
        $id = (new SaleService())->record($this->staffId, ['product_id' => $this->productId, 'quantity' => '2', 'customer_id' => '', 'request_key' => $this->formKey(), 'total_price' => '0.01']);
        $sale = $this->db->table('sales')->where('id', $id)->get()->getRowArray();
        $this->assertSame(3, (int) $this->db->table('products')->where('id', $this->productId)->get()->getRowArray()['stock_quantity']);
        $this->assertEquals(260, $sale['total_price']);
        $this->assertNull($sale['customer_id']);
        $this->assertSame('Test Admin', $sale['staff_name']);
    }

    public function testOversellingRollsBackWithoutCreatingSale(): void
    {
        try {
            (new SaleService())->record($this->staffId, ['product_id' => $this->productId, 'quantity' => '6', 'request_key' => $this->formKey()]);
            $this->fail('Overselling should be rejected.');
        } catch (InvalidArgumentException $error) {
            $this->assertStringContainsString('only 5 available', $error->getMessage());
        }
        $this->assertSame(0, $this->db->table('sales')->countAllResults());
        $this->assertSame(5, (int) $this->db->table('products')->where('id', $this->productId)->get()->getRowArray()['stock_quantity']);
    }

    public function testReplayedFormDoesNotDeductStockTwice(): void
    {
        $form = ['product_id' => $this->productId, 'quantity' => '2', 'request_key' => $this->formKey()];
        $service = new SaleService();
        $first = $service->record($this->staffId, $form);
        $this->assertSame($first, $service->record($this->staffId, $form));
        $this->assertSame(1, $this->db->table('sales')->countAllResults());
        $this->assertSame(3, (int) $this->db->table('products')->where('id', $this->productId)->get()->getRowArray()['stock_quantity']);
    }

    public function testSellingExactlyRemainingStockIsAllowed(): void
    {
        (new SaleService())->record($this->staffId, ['product_id' => $this->productId, 'quantity' => '5', 'request_key' => $this->formKey()]);
        $this->assertSame(0, (int) $this->db->table('products')->where('id', $this->productId)->get()->getRowArray()['stock_quantity']);
    }

    public function testCustomerDeletionPreservesSaleAndSnapshot(): void
    {
        $this->db->table('customers')->insert(['full_name' => 'Test Customer', 'email' => 'test@example.com', 'created_at' => date('Y-m-d H:i:s')]);
        $customer = (int) $this->db->insertID();
        $id = (new SaleService())->record($this->staffId, ['product_id' => $this->productId, 'quantity' => '1', 'customer_id' => $customer, 'request_key' => $this->formKey()]);
        $this->db->table('customers')->where('id', $customer)->delete();
        $sale = $this->db->table('sales')->where('id', $id)->get()->getRowArray();
        $this->assertNull($sale['customer_id']);
        $this->assertSame('Test Customer', $sale['customer_name']);
    }

    public function testAnonymousCannotReachManagementPages(): void
    {
        foreach (['pos', 'pos/record-sale', 'pos/sales', 'pos/customers', 'admin', 'admin/products', 'admin/staff'] as $url) {
            $this->withSession([])->get($url)->assertRedirectTo(site_url('login'));
        }
    }

    public function testStaffCannotAccessAdminProducts(): void
    {
        $this->db->table('users')->where('id', $this->staffId)->update(['role' => 'staff']);
        $this->withSession(['user_id' => $this->staffId, 'auth_version' => 1])->get('admin/products')->assertStatus(403);
    }

    public function testInactiveAndRevokedAccountsCannotUseExistingSession(): void
    {
        $this->db->table('users')->where('id', $this->staffId)->update(['is_active' => 0]);
        $this->withSession(['user_id' => $this->staffId, 'auth_version' => 1])->get('pos')->assertRedirectTo(site_url('login'));
        $this->db->table('users')->where('id', $this->staffId)->update(['is_active' => 1, 'auth_version' => 2]);
        $this->withSession(['user_id' => $this->staffId, 'auth_version' => 1])->get('pos')->assertRedirectTo(site_url('login'));
    }
}

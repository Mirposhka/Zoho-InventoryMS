<?php

namespace Tests\Feature;

use App\Category;
use App\Customer;
use App\OutgoingProduct;
use App\Product;
use App\Purchase;
use App\StockMovement;
use App\Supplier;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'admin', ?string $email = null): User
    {
        $user = new User([
            'name' => ucfirst($role).' User',
            'email' => $email ?? $role.'-'.uniqid().'@example.com',
            'password' => Hash::make('password123'),
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_outgoing_stock_create_update_product_switch_and_delete_preserve_exact_stock(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Hardware']);
        $p1 = Product::create(['category_id' => $category->id, 'name' => 'Bolt', 'price' => 100, 'qty' => 20, 'image' => null]);
        $p2 = Product::create(['category_id' => $category->id, 'name' => 'Nut', 'price' => 50, 'qty' => 10, 'image' => null]);
        $customer = Customer::create(['name' => 'Acme', 'address' => '123 Main', 'email' => 'acme@example.com', 'phone' => '555-0100']);

        // Reject insufficient stock
        $this->actingAs($admin)->postJson('/outgoing', [
            'product_id' => $p1->id,
            'customer_id' => $customer->id,
            'qty' => 25,
            'date' => '2026-12-08',
        ])->assertStatus(422);
        $this->assertSame(20, $p1->fresh()->qty);

        // Create outgoing: 20 - 8 = 12
        $this->actingAs($admin)->postJson('/outgoing', [
            'product_id' => $p1->id,
            'customer_id' => $customer->id,
            'qty' => 8,
            'date' => '2026-12-08',
        ])->assertOk();
        $this->assertSame(12, $p1->fresh()->qty);
        $out = OutgoingProduct::firstOrFail();

        // Update same product qty 8 -> 5: stock must become 15 (not 12 - 5 = 7)
        $this->actingAs($admin)->patchJson("/outgoing/{$out->id}", [
            'product_id' => $p1->id,
            'customer_id' => $customer->id,
            'qty' => 5,
            'date' => '2026-12-08',
        ])->assertOk();
        $this->assertSame(15, $p1->fresh()->qty);

        // Switch product p1 -> p2 (qty 4): p1 restored to 20, p2 deducted to 6
        $this->actingAs($admin)->patchJson("/outgoing/{$out->id}", [
            'product_id' => $p2->id,
            'customer_id' => $customer->id,
            'qty' => 4,
            'date' => '2026-12-08',
        ])->assertOk();
        $this->assertSame(20, $p1->fresh()->qty);
        $this->assertSame(6, $p2->fresh()->qty);

        // Delete outgoing: p2 restored to 10
        $this->actingAs($admin)->deleteJson("/outgoing/{$out->id}")->assertOk();
        $this->assertSame(10, $p2->fresh()->qty);
    }

    public function test_purchase_create_update_and_delete_preserve_exact_stock_and_block_underflow(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Hardware']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Cable', 'price' => 200, 'qty' => 5, 'image' => null]);
        $supplier = Supplier::create(['name' => 'SupplyCo', 'address' => '99 Dock', 'email' => 'supply@example.com', 'phone' => '555-0200']);

        // Create purchase: 5 + 10 = 15
        $this->actingAs($admin)->postJson('/purchases', [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'qty' => 10,
            'date' => '2026-12-08',
        ])->assertOk();
        $this->assertSame(15, $product->fresh()->qty);
        $purchase = Purchase::firstOrFail();

        // Update qty 10 -> 12: stock becomes 17 (not 15 + 12 = 27)
        $this->actingAs($admin)->patchJson("/purchases/{$purchase->id}", [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'qty' => 12,
            'date' => '2026-12-08',
        ])->assertOk();
        $this->assertSame(17, $product->fresh()->qty);

        // Simulate stock dispatched so only 4 remain; deleting purchase of 12 must fail 422
        $product->update(['qty' => 4]);
        $this->actingAs($admin)->deleteJson("/purchases/{$purchase->id}")->assertStatus(422);
        $this->assertSame(4, $product->fresh()->qty);

        // With sufficient stock (14), deleting purchase of 12 leaves 2
        $product->update(['qty' => 14]);
        $this->actingAs($admin)->deleteJson("/purchases/{$purchase->id}")->assertOk();
        $this->assertSame(2, $product->fresh()->qty);
    }

    public function test_product_upload_rejects_php_and_handles_missing_image_file_safely(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Electronics']);

        $phpFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($admin)->postJson('/products', [
            'name' => 'Router',
            'price' => 500,
            'qty' => 3,
            'category_id' => $category->id,
            'image' => $phpFile,
        ])->assertStatus(422);

        // Missing file on disk should not crash destroy
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Switch',
            'price' => 300,
            'qty' => 2,
            'image' => '/upload/products/nonexistent-file.png',
        ]);
        $this->actingAs($admin)->deleteJson("/products/{$product->id}")->assertOk();
    }

    public function test_unique_email_update_and_referential_delete_guards(): void
    {
        $admin = $this->createUser('admin');
        $c1 = Customer::create(['name' => 'One', 'address' => 'Addr 1', 'email' => 'one@example.com', 'phone' => '111']);
        $c2 = Customer::create(['name' => 'Two', 'address' => 'Addr 2', 'email' => 'two@example.com', 'phone' => '222']);

        // Keeping same email succeeds
        $this->actingAs($admin)->patchJson("/customers/{$c1->id}", [
            'name' => 'One Updated',
            'address' => 'Addr 1',
            'email' => 'one@example.com',
            'phone' => '111-999',
        ])->assertOk();

        // Colliding with another customer's email fails 422
        $this->actingAs($admin)->patchJson("/customers/{$c1->id}", [
            'name' => 'One',
            'address' => 'Addr 1',
            'email' => $c2->email,
            'phone' => '111',
        ])->assertStatus(422);

        // Sale store validates unique against sales table (not customers)
        $this->actingAs($admin)->postJson('/sales', [
            'name' => 'Rep One',
            'address' => 'HQ',
            'email' => 'one@example.com',
            'phone' => '333',
        ])->assertOk();

        // Deleting a category with products returns 422
        $category = Category::create(['name' => 'Tools']);
        Product::create(['category_id' => $category->id, 'name' => 'Wrench', 'price' => 40, 'qty' => 5, 'image' => null]);
        $this->actingAs($admin)->deleteJson("/categories/{$category->id}")->assertStatus(422);
    }

    public function test_rbac_user_management_and_register_does_not_hijack_admin_session(): void
    {
        $admin = $this->createUser('admin', 'admin@example.com');
        $staff = $this->createUser('staff', 'staff@example.com');

        // Staff gets 403 on user management & registration
        $this->actingAs($staff)->get('/user')->assertStatus(403);
        $this->actingAs($staff)->get('/register')->assertStatus(403);

        // Admin registering a new staff user stays logged in as admin
        $this->actingAs($admin)->post('/register', [
            'name' => 'New Hire',
            'email' => 'newhire@example.com',
            'role' => 'staff',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('user.index'));

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', ['email' => 'newhire@example.com', 'role' => 'staff']);

        // Admin cannot delete self or demote last admin
        $this->actingAs($admin)->deleteJson("/user/{$admin->id}")->assertStatus(422);
        $this->actingAs($admin)->patchJson("/user/{$admin->id}", [
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role' => 'staff',
        ])->assertStatus(422);
    }

    public function test_datatables_escapes_xss_in_category_name(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => '<script>alert(1)</script>']);
        Product::create(['category_id' => $category->id, 'name' => 'Item', 'price' => 10, 'qty' => 1, 'image' => null]);

        $response = $this->actingAs($admin)->getJson('/apiProducts');
        $response->assertOk();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->createUser('staff', 'locked@example.com');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'locked@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'locked@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $staff = $this->createUser('staff', 'self@example.com');

        // Wrong current password rejected
        $this->actingAs($staff)->postJson('/account/password', [
            'current_password' => 'wrongpass',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(422);

        // Valid change succeeds and hashes new password
        $this->actingAs($staff)->postJson('/account/password', [
            'current_password' => 'password123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('newpass123', $staff->fresh()->password));
    }

    public function test_product_filters_remove_image_and_exports_work(): void
    {
        $admin = $this->createUser('admin');
        $c1 = Category::create(['name' => 'Cat A']);
        $c2 = Category::create(['name' => 'Cat B']);

        $outItem = Product::create(['category_id' => $c1->id, 'name' => 'EmptyItem', 'price' => 100, 'qty' => 0, 'image' => '/upload/products/missing.png']);
        Product::create(['category_id' => $c1->id, 'name' => 'LowItem', 'price' => 100, 'qty' => 3, 'image' => null]);
        Product::create(['category_id' => $c2->id, 'name' => 'FullItem', 'price' => 100, 'qty' => 25, 'image' => null]);

        // Filter by low_stock returns only LowItem
        $res = $this->actingAs($admin)->getJson('/apiProducts?stock_status=low_stock')->assertOk();
        $this->assertCount(1, $res->json('data'));
        $this->assertSame('LowItem', $res->json('data.0.name'));

        // Filter by category returns only Cat B
        $resCat = $this->actingAs($admin)->getJson("/apiProducts?category_id={$c2->id}")->assertOk();
        $this->assertCount(1, $resCat->json('data'));
        $this->assertSame('FullItem', $resCat->json('data.0.name'));

        // Remove image clears image column cleanly
        $this->actingAs($admin)->patchJson("/products/{$outItem->id}", [
            'name' => 'EmptyItem',
            'price' => 100,
            'qty' => 0,
            'category_id' => $c1->id,
            'remove_image' => 1,
        ])->assertOk();
        $this->assertNull($outItem->fresh()->image);

        // Exports return 200
        $this->actingAs($admin)->get('/exportProductsAll')->assertOk();
        $this->actingAs($admin)->get('/exportProductsAllExcel')->assertOk();
    }

    public function test_date_range_filtering_live_stock_payload_and_dashboard_metrics(): void
    {
        $admin = $this->createUser('admin');
        $cat = Category::create(['name' => 'General']);
        $prod = Product::create(['category_id' => $cat->id, 'name' => 'Widget', 'price' => 250, 'qty' => 20, 'image' => null]);
        $cust = Customer::create(['name' => 'Buyer', 'address' => 'St 1', 'email' => 'buyer@example.com', 'phone' => '12345']);
        $sup = Supplier::create(['name' => 'Maker', 'address' => 'St 2', 'email' => 'maker@example.com', 'phone' => '67890']);

        $storeRes = $this->actingAs($admin)->postJson('/outgoing', [
            'product_id' => $prod->id,
            'customer_id' => $cust->id,
            'qty' => 4,
            'date' => '2026-11-01',
        ])->assertOk();
        $this->assertSame(16, $storeRes->json("updated_stocks.{$prod->id}.qty"));

        $this->actingAs($admin)->postJson('/outgoing', [
            'product_id' => $prod->id,
            'customer_id' => $cust->id,
            'qty' => 2,
            'date' => '2026-12-05',
        ])->assertOk();

        $this->actingAs($admin)->postJson('/purchases', [
            'product_id' => $prod->id,
            'supplier_id' => $sup->id,
            'qty' => 5,
            'date' => '2026-12-06',
        ])->assertOk();

        // Date filter returns only December outgoing record
        $filteredOut = $this->actingAs($admin)->getJson('/apiOutgoing?date_from=2026-12-01&date_to=2026-12-31')->assertOk();
        $this->assertCount(1, $filteredOut->json('data'));
        $this->assertSame('2026-12-05', $filteredOut->json('data.0.date'));

        // Date filter returns 0 November purchases
        $filteredIn = $this->actingAs($admin)->getJson('/apiPurchases?date_from=2026-11-01&date_to=2026-11-30')->assertOk();
        $this->assertCount(0, $filteredIn->json('data'));

        // Dashboard loads cleanly with inventory value (19 * 250 = 4,750)
        $this->actingAs($admin)->get('/home')
            ->assertOk()
            ->assertSee('4,750');
    }

    public function test_sku_reorder_point_product_card_and_stock_ledger_adjustments(): void
    {
        $admin = $this->createUser('admin');
        $cat = Category::create(['name' => 'Fasteners']);

        // Create product with SKU, unit, custom reorder_level = 15, opening qty = 10 (low!)
        $this->actingAs($admin)->postJson('/products', [
            'sku' => 'fst-001',
            'name' => 'Hex Bolt',
            'price' => 50,
            'qty' => 10,
            'unit' => 'box',
            'reorder_level' => 15,
            'category_id' => $cat->id,
        ])->assertOk();

        $product = Product::where('sku', 'FST-001')->firstOrFail();
        $this->assertSame('low', $product->stockStatus());
        $this->assertSame(1, StockMovement::where('product_id', $product->id)->count());

        // Duplicate SKU rejected
        $this->actingAs($admin)->postJson('/products', [
            'sku' => 'FST-001',
            'name' => 'Duplicate Bolt',
            'price' => 50,
            'qty' => 1,
            'category_id' => $cat->id,
        ])->assertStatus(422);

        // Dynamic low_stock filter matches qty=10 because reorder_level=15
        $lowRes = $this->actingAs($admin)->getJson('/apiProducts?stock_status=low_stock')->assertOk();
        $this->assertCount(1, $lowRes->json('data'));

        // Manual stock adjustment: add 10 -> 20, subtract 50 fails 422, set 12 -> 12
        $this->actingAs($admin)->postJson('/stock-movements/adjust', [
            'product_id' => $product->id,
            'mode' => 'add',
            'qty' => 10,
            'reason' => 'Cycle count surplus',
        ])->assertOk();
        $this->assertSame(20, $product->fresh()->qty);

        $this->actingAs($admin)->postJson('/stock-movements/adjust', [
            'product_id' => $product->id,
            'mode' => 'subtract',
            'qty' => 50,
            'reason' => 'Invalid deduction',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/stock-movements/adjust', [
            'product_id' => $product->id,
            'mode' => 'set',
            'qty' => 12,
            'reason' => 'Physical audit',
        ])->assertOk();
        $this->assertSame(12, $product->fresh()->qty);
        $this->assertSame(3, StockMovement::where('product_id', $product->id)->count());

        // Product Stock Card & Ledger pages and exports load cleanly
        $this->actingAs($admin)->get("/products/{$product->id}")->assertOk()->assertSee('FST-001')->assertSee('Physical audit');
        $this->actingAs($admin)->get('/stock-movements')->assertOk();
        $this->actingAs($admin)->get('/exportStockMovementsAll')->assertOk();
        $this->actingAs($admin)->get('/exportStockMovementsAllExcel')->assertOk();
    }

    public function test_financial_snapshots_reports_and_global_search(): void
    {
        $admin = $this->createUser('admin');
        $cat = Category::create(['name' => 'Audio']);
        $prod = Product::create(['category_id' => $cat->id, 'sku' => 'AUD-99', 'name' => 'Studio Mic', 'price' => 1000, 'qty' => 10, 'unit' => 'pcs', 'reorder_level' => 3, 'image' => null]);
        $cust = Customer::create(['name' => 'Podcast Studio', 'address' => '100 Wave', 'email' => 'studio@example.com', 'phone' => '999']);
        $sup = Supplier::create(['name' => 'Mic Corp', 'address' => '200 Sound', 'email' => 'mic@example.com', 'phone' => '888']);

        $this->actingAs($admin)->postJson('/purchases', [
            'product_id' => $prod->id,
            'supplier_id' => $sup->id,
            'qty' => 5,
            'unit_price' => 700,
            'date' => now()->toDateString(),
            'notes' => 'Batch A',
        ])->assertOk();

        $purchase = Purchase::firstOrFail();
        $this->assertStringStartsWith('PO-', $purchase->reference_no);
        $this->assertSame(3500, $purchase->total_price);

        $this->actingAs($admin)->postJson('/outgoing', [
            'product_id' => $prod->id,
            'customer_id' => $cust->id,
            'qty' => 3,
            'unit_price' => 1200,
            'date' => now()->toDateString(),
            'notes' => 'Express order',
        ])->assertOk();

        $outgoing = OutgoingProduct::firstOrFail();
        $this->assertStringStartsWith('SO-', $outgoing->reference_no);
        $this->assertSame(3600, $outgoing->total_price);

        // Invoices render financial totals
        $this->actingAs($admin)->get("/exportPurchase/{$purchase->id}")->assertOk();
        $this->actingAs($admin)->get("/exportOutgoing/{$outgoing->id}")->assertOk();

        // Reports page & PDF render cleanly
        $this->actingAs($admin)->get('/reports')->assertOk()->assertSee('Studio Mic')->assertSee('3,600');
        $this->actingAs($admin)->get('/reports/pdf')->assertOk();

        // Global Ctrl+K search finds product by SKU
        $search = $this->actingAs($admin)->getJson('/api/search?q=AUD-99')->assertOk();
        $this->assertSame('Studio Mic', $search->json('results.0.title'));
    }
}

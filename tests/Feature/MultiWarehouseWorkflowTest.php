<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Mutation;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiWarehouseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;
    private Supplier $supplier;
    private Warehouse $wh1;
    private Warehouse $wh2;
    private Rack $rack1A;
    private Rack $rack1B;
    private Rack $rack2A;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'      => 'admin_warehouse',
            'is_active' => true,
        ]);

        $this->category = Category::create(['name' => 'Elektronik']);
        $this->supplier = Supplier::create([
            'code'      => 'SUP-TEST',
            'name'      => 'PT Pemasok Test',
            'is_active' => true,
        ]);

        $this->wh1 = Warehouse::create([
            'code'      => 'GDG-T1',
            'name'      => 'Gudang 1',
            'is_active' => true,
        ]);

        $this->wh2 = Warehouse::create([
            'code'      => 'GDG-T2',
            'name'      => 'Gudang 2',
            'is_active' => true,
        ]);

        $this->rack1A = Rack::create([
            'warehouse_id' => $this->wh1->id,
            'code'         => 'R1-A',
            'name'         => 'Rak 1A',
            'is_active'    => true,
        ]);

        $this->rack1B = Rack::create([
            'warehouse_id' => $this->wh1->id,
            'code'         => 'R1-B',
            'name'         => 'Rak 1B',
            'is_active'    => true,
        ]);

        $this->rack2A = Rack::create([
            'warehouse_id' => $this->wh2->id,
            'code'         => 'R2-A',
            'name'         => 'Rak 2A',
            'is_active'    => true,
        ]);
    }

    public function test_can_create_product_with_initial_stock_at_chosen_warehouse_and_rack(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'code'          => 'SKU-001',
            'name'          => 'Scanner Barcode',
            'category_id'   => $this->category->id,
            'supplier_id'   => $this->supplier->id,
            'unit'          => 'Unit',
            'stock'         => 15,
            'minimum_stock' => 3,
            'warehouse_id'  => $this->wh2->id,
            'rack_id'       => $this->rack2A->id,
            'price'         => 500000,
            'sell_price'    => 750000,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('code', 'SKU-001')->firstOrFail();
        $this->assertEquals(750000, (float) $product->sell_price);
        $this->assertEquals(15, $product->stockAt($this->wh2->id, $this->rack2A->id));
        $this->assertEquals(0, $product->stockAt($this->wh1->id, $this->rack1A->id));
    }

    public function test_incoming_goods_adds_stock_to_target_rack_and_rejects_mismatched_rack(): void
    {
        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'SKU-002',
            'name'          => 'Printer Thermal',
            'unit'          => 'Unit',
            'stock'         => 0,
            'minimum_stock' => 2,
            'price'         => 1000000,
            'sell_price'    => 1300000,
            'is_active'     => true,
        ]);

        // Mismatched rack (rack2A belongs to wh2, not wh1)
        $badResponse = $this->actingAs($this->admin)->post(route('incoming.store'), [
            'supplier_id'  => $this->supplier->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack2A->id,
            'date'         => date('Y-m-d'),
            'products'     => [
                ['product_id' => $product->id, 'quantity' => 5, 'price' => 1000000],
            ],
        ]);
        $badResponse->assertSessionHas('error');
        $this->assertEquals(0, $product->totalStock());

        // Valid incoming to wh1 -> rack1A
        $goodResponse = $this->actingAs($this->admin)->post(route('incoming.store'), [
            'supplier_id'  => $this->supplier->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'date'         => date('Y-m-d'),
            'products'     => [
                ['product_id' => $product->id, 'quantity' => 10, 'price' => 1000000],
            ],
        ]);
        $goodResponse->assertRedirect(route('incoming.index'));
        $this->assertEquals(10, $product->stockAt($this->wh1->id, $this->rack1A->id));
    }

    public function test_transfer_partial_stock_across_warehouses_and_rollback(): void
    {
        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'SKU-003',
            'name'          => 'Label Stiker',
            'unit'          => 'Roll',
            'stock'         => 20,
            'minimum_stock' => 5,
            'price'         => 20000,
            'sell_price'    => 35000,
            'is_active'     => true,
        ]);

        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'quantity'     => 20,
        ]);

        // Transfer 8 units from wh1/rack1A to wh2/rack2A
        $res = $this->actingAs($this->admin)->post(route('mutations.store'), [
            'product_id'        => $product->id,
            'from_warehouse_id' => $this->wh1->id,
            'from_rack_id'      => $this->rack1A->id,
            'to_warehouse_id'   => $this->wh2->id,
            'to_rack_id'        => $this->rack2A->id,
            'quantity'          => 8,
            'date'              => date('Y-m-d'),
            'description'       => 'Distribusi ke cabang',
        ]);

        $res->assertRedirect(route('mutations.index'));
        $this->assertEquals(12, $product->stockAt($this->wh1->id, $this->rack1A->id));
        $this->assertEquals(8, $product->stockAt($this->wh2->id, $this->rack2A->id));

        // Rollback transfer
        $mutation = Mutation::firstOrFail();
        $delRes = $this->actingAs($this->admin)->delete(route('mutations.destroy', $mutation));
        $delRes->assertRedirect(route('mutations.index'));

        $this->assertEquals(20, $product->stockAt($this->wh1->id, $this->rack1A->id));
        $this->assertEquals(0, $product->stockAt($this->wh2->id, $this->rack2A->id));
    }

    public function test_sales_can_split_same_product_across_two_warehouses_with_customer(): void
    {
        $customer = Customer::create([
            'code'      => 'CUST-01',
            'name'      => 'Toko Abadi',
            'address'   => 'Jl. Merdeka No. 9',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'SKU-004',
            'name'          => 'Kardus Packing',
            'unit'          => 'Pcs',
            'stock'         => 10,
            'minimum_stock' => 2,
            'price'         => 5000,
            'sell_price'    => 9000,
            'is_active'     => true,
        ]);

        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'quantity'     => 6,
        ]);
        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh2->id,
            'rack_id'      => $this->rack2A->id,
            'quantity'     => 4,
        ]);

        $res = $this->actingAs($this->admin)->post(route('outgoing.store'), [
            'date'        => date('Y-m-d'),
            'customer_id' => $customer->id,
            'products'    => [
                [
                    'product_id'   => $product->id,
                    'warehouse_id' => $this->wh1->id,
                    'rack_id'      => $this->rack1A->id,
                    'quantity'     => 5,
                    'sell_price'   => 9000,
                ],
                [
                    'product_id'   => $product->id,
                    'warehouse_id' => $this->wh2->id,
                    'rack_id'      => $this->rack2A->id,
                    'quantity'     => 3,
                    'sell_price'   => 9000,
                ],
            ],
        ]);

        $res->assertRedirect(route('outgoing.index'));

        $sale = OutgoingGood::firstOrFail();
        $this->assertEquals($customer->id, $sale->customer_id);
        $this->assertEquals('Toko Abadi', $sale->receiver);
        $this->assertEquals('Jl. Merdeka No. 9', $sale->destination);
        $this->assertEquals(1, $product->stockAt($this->wh1->id, $this->rack1A->id));
        $this->assertEquals(1, $product->stockAt($this->wh2->id, $this->rack2A->id));
        $this->assertEquals(2, $product->totalStock());
    }

    public function test_sales_return_and_purchase_return_update_stock_locations(): void
    {
        $customer = Customer::create([
            'code'      => 'CUST-02',
            'name'      => 'CV Sentosa',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'SKU-005',
            'name'          => 'Mouse Optical',
            'unit'          => 'Unit',
            'stock'         => 10,
            'minimum_stock' => 2,
            'price'         => 40000,
            'sell_price'    => 70000,
            'is_active'     => true,
        ]);

        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1B->id,
            'quantity'     => 10,
        ]);

        // 1. Sales return (+4 units)
        $res1 = $this->actingAs($this->admin)->post(route('returns.store'), [
            'type'         => 'sales_return',
            'date'         => date('Y-m-d'),
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1B->id,
            'customer_id'  => $customer->id,
            'products'     => [
                ['product_id' => $product->id, 'quantity' => 4, 'notes' => 'Salah pesan'],
            ],
        ]);
        $res1->assertRedirect(route('returns.index'));
        $this->assertEquals(14, $product->stockAt($this->wh1->id, $this->rack1B->id));

        // 2. Purchase return (-3 units)
        $res2 = $this->actingAs($this->admin)->post(route('returns.store'), [
            'type'         => 'purchase_return',
            'date'         => date('Y-m-d'),
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1B->id,
            'supplier_id'  => $this->supplier->id,
            'products'     => [
                ['product_id' => $product->id, 'quantity' => 3, 'notes' => 'Cacat pabrik'],
            ],
        ]);
        $res2->assertRedirect(route('returns.index'));
        $this->assertEquals(11, $product->stockAt($this->wh1->id, $this->rack1B->id));

        // 3. Delete purchase return -> restores +3 units -> 14
        $purchaseReturn = ProductReturn::where('type', 'purchase_return')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('returns.destroy', $purchaseReturn))
            ->assertRedirect(route('returns.index'));
        $this->assertEquals(14, $product->stockAt($this->wh1->id, $this->rack1B->id));
    }

    public function test_warehouse_print_sheet_and_delete_protection(): void
    {
        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'SKU-006',
            'name'          => 'Kertas Thermal',
            'unit'          => 'Roll',
            'stock'         => 5,
            'minimum_stock' => 1,
            'price'         => 10000,
            'sell_price'    => 15000,
            'is_active'     => true,
        ]);

        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'quantity'     => 5,
        ]);

        // Warehouse print sheet loads cleanly
        $this->actingAs($this->admin)
            ->get(route('warehouses.print', $this->wh1))
            ->assertOk()
            ->assertSee('Kertas Thermal');

        // Product with active stock cannot be deleted
        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_barcode_labels_return_print_stock_page_and_seeder(): void
    {
        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'BRG-LBL-1',
            'name'          => 'Label Tester',
            'unit'          => 'Pcs',
            'stock'         => 3,
            'minimum_stock' => 1,
            'price'         => 10000,
            'sell_price'    => 18000,
            'is_active'     => true,
        ]);

        // Barcode label views
        $this->actingAs($this->admin)
            ->get(route('racks.print', [$this->wh1, $this->rack1A]))
            ->assertOk()
            ->assertSee('R1-A')
            ->assertSee('<svg', false);

        $this->actingAs($this->admin)
            ->get(route('products.print-label', $product))
            ->assertOk()
            ->assertSee('BRG-LBL-1')
            ->assertSee('<svg', false);

        // Return print view
        $this->actingAs($this->admin)->post(route('returns.store'), [
            'type'         => 'sales_return',
            'date'         => date('Y-m-d'),
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'party_name'   => 'Pelanggan Uji',
            'products'     => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('returns.index'));

        $ret = ProductReturn::firstOrFail();
        $this->actingAs($this->admin)
            ->get(route('returns.print', $ret))
            ->assertOk()
            ->assertSee($ret->return_code)
            ->assertSee('Pelanggan Uji');

        // Stock per location page
        $this->actingAs($this->admin)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Label Tester');

        // DatabaseSeeder creates StockLocation & sell_price cleanly
        $this->seed();
        $seededProduct = Product::where('code', 'BRG001')->firstOrFail();
        $this->assertGreaterThan(0, (float) $seededProduct->sell_price);
        $this->assertGreaterThan(0, $seededProduct->totalStock());
    }

    public function test_stock_opname_per_warehouse_rack_and_all_reports(): void
    {
        $product = Product::create([
            'category_id'   => $this->category->id,
            'code'          => 'SKU-OPN-1',
            'name'          => 'Barang Opname',
            'unit'          => 'Unit',
            'stock'         => 18,
            'minimum_stock' => 2,
            'price'         => 50000,
            'sell_price'    => 75000,
            'is_active'     => true,
        ]);

        // 10 in wh1/rack1A, 8 in wh2/rack2A
        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'quantity'     => 10,
        ]);
        StockLocation::create([
            'product_id'   => $product->id,
            'warehouse_id' => $this->wh2->id,
            'rack_id'      => $this->rack2A->id,
            'quantity'     => 8,
        ]);

        // Opname wh1/rack1A: fisik 7 (selisih -3), wh2/rack2A tetap 8
        $this->actingAs($this->admin)->post(route('opname.store'), [
            'date'         => date('Y-m-d'),
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1A->id,
            'description'  => 'Opname rak 1A',
            'products'     => [
                ['product_id' => $product->id, 'physical_stock' => 7, 'notes' => 'Hilang 3'],
            ],
        ])->assertRedirect(route('opname.index'));

        $this->assertEquals(7, $product->stockAt($this->wh1->id, $this->rack1A->id));
        $this->assertEquals(8, $product->stockAt($this->wh2->id, $this->rack2A->id));
        $this->assertEquals(15, $product->totalStock());

        // Check opname index, create, show
        $opname = \App\Models\StockOpname::firstOrFail();
        $this->actingAs($this->admin)->get(route('opname.index'))->assertOk()->assertSee($opname->opname_code);
        $this->actingAs($this->admin)->get(route('opname.create'))->assertOk()->assertSee('Barang Opname');
        $this->actingAs($this->admin)->get(route('opname.show', $opname))->assertOk()->assertSee('Hilang 3');

        // Check all 5 reports load cleanly with warehouse filter
        $this->actingAs($this->admin)->get(route('reports.stock', ['warehouse_id' => $this->wh1->id]))->assertOk()->assertSee('Barang Opname');
        $this->actingAs($this->admin)->get(route('reports.incoming', ['warehouse_id' => $this->wh1->id]))->assertOk();
        $this->actingAs($this->admin)->get(route('reports.outgoing', ['warehouse_id' => $this->wh1->id]))->assertOk();
        $this->actingAs($this->admin)->get(route('reports.products'))->assertOk()->assertSee('Barang Opname');
        $this->actingAs($this->admin)->get(route('reports.opname', ['warehouse_id' => $this->wh1->id]))->assertOk()->assertSee($opname->opname_code);
    }
}

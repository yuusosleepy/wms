<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\IncomingDetail;
use App\Models\IncomingGood;
use App\Models\Mutation;
use App\Models\OutgoingDetail;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\StockOpname;
use App\Models\StockOpnameDetail;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $supervisor;
    private Category $catElektronik;
    private Category $catAtk;
    private Supplier $supplier;
    private Customer $customer;
    private Warehouse $wh1;
    private Warehouse $wh2;
    private Rack $rack1;
    private Rack $rack2;
    private Product $product1;
    private Product $product2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name'      => 'Admin Gudang Test',
            'role'      => 'admin_warehouse',
            'is_active' => true,
        ]);

        $this->supervisor = User::factory()->create([
            'name'      => 'Supervisor Test',
            'role'      => 'supervisor',
            'is_active' => true,
        ]);

        $this->catElektronik = Category::create([
            'name'        => 'Elektronik',
            'description' => 'Perangkat elektronik',
        ]);

        $this->catAtk = Category::create([
            'name'        => 'ATK',
            'description' => 'Alat tulis kantor',
        ]);

        $this->supplier = Supplier::create([
            'code'           => 'SUP-01',
            'name'           => 'PT Sumber Makmur',
            'contact_person' => 'Budi',
            'phone'          => '08123456789',
            'is_active'      => true,
        ]);

        $this->customer = Customer::create([
            'code'           => 'CUST-01',
            'name'           => 'Toko Sejahtera',
            'contact_person' => 'Andi',
            'phone'          => '08987654321',
            'address'        => 'Jl. Merdeka No. 10',
            'is_active'      => true,
        ]);

        $this->wh1 = Warehouse::create([
            'code'      => 'GDG-01',
            'name'      => 'Gudang Utama',
            'address'   => 'Kawasan Industri Blok A',
            'is_active' => true,
        ]);

        $this->wh2 = Warehouse::create([
            'code'      => 'GDG-02',
            'name'      => 'Gudang Cabang',
            'address'   => 'Kawasan Industri Blok B',
            'is_active' => true,
        ]);

        $this->rack1 = Rack::create([
            'warehouse_id' => $this->wh1->id,
            'code'         => 'A-01',
            'name'         => 'Rak A1',
            'is_active'    => true,
        ]);

        $this->rack2 = Rack::create([
            'warehouse_id' => $this->wh2->id,
            'code'         => 'B-01',
            'name'         => 'Rak B1',
            'is_active'    => true,
        ]);

        $this->product1 = Product::create([
            'category_id'   => $this->catElektronik->id,
            'supplier_id'   => $this->supplier->id,
            'code'          => 'BRG-001',
            'name'          => 'Scanner Barcode HD',
            'unit'          => 'Unit',
            'stock'         => 20,
            'minimum_stock' => 5,
            'price'         => 450000,
            'sell_price'    => 650000,
            'is_active'     => true,
        ]);

        $this->product2 = Product::create([
            'category_id'   => $this->catAtk->id,
            'supplier_id'   => $this->supplier->id,
            'code'          => 'BRG-002',
            'name'          => 'Kertas Thermal 80mm',
            'unit'          => 'Roll',
            'stock'         => 3,
            'minimum_stock' => 10,
            'price'         => 15000,
            'sell_price'    => 25000,
            'is_active'     => true,
        ]);

        StockLocation::create([
            'product_id'   => $this->product1->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1->id,
            'quantity'     => 20,
        ]);

        StockLocation::create([
            'product_id'   => $this->product2->id,
            'warehouse_id' => $this->wh2->id,
            'rack_id'      => $this->rack2->id,
            'quantity'     => 3,
        ]);

        $incoming = IncomingGood::create([
            'transaction_code' => 'GR-20261203-001',
            'supplier_id'      => $this->supplier->id,
            'warehouse_id'     => $this->wh1->id,
            'rack_id'          => $this->rack1->id,
            'date'             => '2026-12-01',
            'user_id'          => $this->admin->id,
            'status'           => 'confirmed',
        ]);

        IncomingDetail::create([
            'incoming_id' => $incoming->id,
            'product_id'  => $this->product1->id,
            'quantity'    => 20,
            'price'       => 450000,
        ]);

        Mutation::create([
            'transaction_code'  => 'TRF-20261203-001',
            'product_id'        => $this->product1->id,
            'from_location'     => 'Gudang Utama - Rak A1',
            'to_location'       => 'Gudang Cabang - Rak B1',
            'from_warehouse_id' => $this->wh1->id,
            'from_rack_id'      => $this->rack1->id,
            'to_warehouse_id'   => $this->wh2->id,
            'to_rack_id'        => $this->rack2->id,
            'quantity'          => 2,
            'date'              => '2026-12-02',
            'user_id'           => $this->admin->id,
            'description'       => 'Restock cabang',
        ]);

        $outgoing = OutgoingGood::create([
            'transaction_code' => 'SO-20261203-001',
            'date'             => '2026-12-03',
            'customer_id'      => $this->customer->id,
            'destination'      => $this->customer->address,
            'receiver'         => $this->customer->name,
            'user_id'          => $this->admin->id,
            'status'           => 'confirmed',
        ]);

        OutgoingDetail::create([
            'outgoing_id'  => $outgoing->id,
            'product_id'   => $this->product1->id,
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1->id,
            'quantity'     => 4,
            'sell_price'   => 650000,
        ]);

        $return = ProductReturn::create([
            'return_code'  => 'RET-20261203-001',
            'type'         => 'sales_return',
            'date'         => '2026-12-03',
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1->id,
            'customer_id'  => $this->customer->id,
            'party_name'   => $this->customer->name,
            'user_id'      => $this->admin->id,
        ]);

        ProductReturnDetail::create([
            'return_id'  => $return->id,
            'product_id' => $this->product1->id,
            'quantity'   => 1,
            'notes'      => 'Kemasan penyok',
        ]);

        $opname = StockOpname::create([
            'opname_code'  => 'OPN-20261203-001',
            'date'         => '2026-12-03',
            'warehouse_id' => $this->wh1->id,
            'rack_id'      => $this->rack1->id,
            'user_id'      => $this->admin->id,
            'status'       => 'confirmed',
        ]);

        StockOpnameDetail::create([
            'opname_id'      => $opname->id,
            'product_id'     => $this->product1->id,
            'system_stock'   => 20,
            'physical_stock' => 19,
            'difference'     => -1,
            'notes'          => 'Selisih 1 unit',
        ]);
    }

    public function test_all_16_export_routes_return_valid_styled_xlsx(): void
    {
        $routes = [
            'products.export-excel'         => ['WMS GUDANG — MASTER DATA & STOK BARANG', 'Scanner Barcode HD'],
            'categories.export-excel'       => ['WMS GUDANG — MASTER DATA KATEGORI BARANG', 'Elektronik'],
            'suppliers.export-excel'        => ['WMS GUDANG — MASTER DATA SUPPLIER', 'PT Sumber Makmur'],
            'customers.export-excel'        => ['WMS GUDANG — MASTER DATA CUSTOMER', 'Toko Sejahtera'],
            'warehouses.export-excel'       => ['WMS GUDANG — MASTER DATA GUDANG', 'Gudang Utama'],
            'stock.export-excel'            => ['WMS GUDANG — DATA STOK PER LOKASI GUDANG & RAK', 'Scanner Barcode HD'],
            'incoming.export-excel'         => ['WMS GUDANG — REKAP PENERIMAAN BARANG', 'GR-20261203-001'],
            'mutations.export-excel'        => ['WMS GUDANG — REKAP TRANSFER BARANG', 'TRF-20261203-001'],
            'outgoing.export-excel'         => ['WMS GUDANG — REKAP PENJUALAN & BARANG KELUAR', 'SO-20261203-001'],
            'returns.export-excel'          => ['WMS GUDANG — REKAP RETUR BARANG', 'RET-20261203-001'],
            'opname.export-excel'           => ['WMS GUDANG — REKAP STOCK OPNAME', 'OPN-20261203-001'],
            'reports.products.export-excel' => ['WMS GUDANG — LAPORAN DATA BARANG', 'Scanner Barcode HD'],
            'reports.incoming.export-excel' => ['WMS GUDANG — LAPORAN PENERIMAAN BARANG', 'GR-20261203-001'],
            'reports.outgoing.export-excel' => ['WMS GUDANG — LAPORAN PENJUALAN BARANG', 'SO-20261203-001'],
            'reports.stock.export-excel'    => ['WMS GUDANG — LAPORAN STOK BARANG', 'Scanner Barcode HD'],
            'reports.opname.export-excel'   => ['WMS GUDANG — LAPORAN STOCK OPNAME', 'OPN-20261203-001'],
        ];

        foreach ($routes as $routeName => [$expectedBanner, $expectedText]) {
            $response = $this->actingAs($this->supervisor)->get(route($routeName));

            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $disposition = $response->headers->get('Content-Disposition');
            $this->assertStringContainsString('.xlsx', (string) $disposition, "Route {$routeName} should return .xlsx extension");

            $parsed = $this->inspectXlsx($response->getContent(), $routeName);

            $this->assertContains($expectedBanner, $parsed['strings'], "Missing title banner in {$routeName}");
            $this->assertContains($expectedText, $parsed['strings'], "Missing expected row value in {$routeName}");
            $this->assertStringContainsString('Tanggal Export:', $parsed['joinedStrings'], "Missing export timestamp in {$routeName}");
            $this->assertStringContainsString('Sistem Informasi Manajemen Gudang (WMS Gudang)', $parsed['joinedStrings'], "Missing footer in {$routeName}");
            $this->assertStringContainsString('state="frozen"', $parsed['sheetXml'], "Missing freeze pane in {$routeName}");
            $this->assertStringContainsString('<autoFilter ', $parsed['sheetXml'], "Missing autoFilter in {$routeName}");
            $this->assertStringContainsString('formatCode="&quot;Rp &quot;#,##0"', $parsed['stylesXml'], "Missing Rupiah format in {$routeName}");
        }
    }

    public function test_filters_are_respected_in_exports_including_empty_results(): void
    {
        // Filter products by category ATK -> only Kertas Thermal 80mm should appear
        $res = $this->actingAs($this->admin)->get(route('products.export-excel', [
            'category_id' => $this->catAtk->id,
        ]));
        $res->assertOk();
        $parsed = $this->inspectXlsx($res->getContent(), 'products filtered');
        $this->assertContains('Kertas Thermal 80mm', $parsed['strings']);
        $this->assertNotContains('Scanner Barcode HD', $parsed['strings']);
        $this->assertStringContainsString('Filter: Kategori: ATK', $parsed['joinedStrings']);

        // Filter stock report by warehouse 2 -> only product2 appears
        $resStock = $this->actingAs($this->admin)->get(route('reports.stock.export-excel', [
            'warehouse_id' => $this->wh2->id,
        ]));
        $resStock->assertOk();
        $parsedStock = $this->inspectXlsx($resStock->getContent(), 'stock report filtered');
        $this->assertContains('Kertas Thermal 80mm', $parsedStock['strings']);
        $this->assertNotContains('Scanner Barcode HD', $parsedStock['strings']);

        // Empty dataset export must still be valid XLSX with empty state message
        $resEmpty = $this->actingAs($this->admin)->get(route('incoming.export-excel', [
            'date_from' => '2099-01-01',
        ]));
        $resEmpty->assertOk();
        $parsedEmpty = $this->inspectXlsx($resEmpty->getContent(), 'incoming empty');
        $this->assertContains('Tidak ada data yang sesuai dengan filter.', $parsedEmpty['strings']);
    }

    public function test_all_module_and_report_pages_render_export_excel_button(): void
    {
        $pages = [
            'products.index'   => route('products.export-excel'),
            'categories.index' => route('categories.export-excel'),
            'suppliers.index'  => route('suppliers.export-excel'),
            'customers.index'  => route('customers.export-excel'),
            'warehouses.index' => route('warehouses.export-excel'),
            'stock.index'      => route('stock.export-excel'),
            'incoming.index'   => route('incoming.export-excel'),
            'mutations.index'  => route('mutations.export-excel'),
            'outgoing.index'   => route('outgoing.export-excel'),
            'returns.index'    => route('returns.export-excel'),
            'opname.index'     => route('opname.export-excel'),
            'reports.products' => route('reports.products.export-excel'),
            'reports.incoming' => route('reports.incoming.export-excel'),
            'reports.outgoing' => route('reports.outgoing.export-excel'),
            'reports.stock'    => route('reports.stock.export-excel'),
            'reports.opname'   => route('reports.opname.export-excel'),
        ];

        foreach ($pages as $pageRoute => $expectedHref) {
            $response = $this->actingAs($this->admin)->get(route($pageRoute));
            $response->assertOk();
            $response->assertSee($expectedHref, false);
            $response->assertSee('Export Excel', false);
        }
    }

    /**
     * @return array{strings:array<int, string>, joinedStrings:string, sheetXml:string, stylesXml:string}
     */
    private function inspectXlsx(string $binary, string $label): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, $binary);

        $zip = new ZipArchive();
        $openResult = $zip->open($tmp);
        $this->assertTrue($openResult === true, "XLSX for {$label} must be a valid zip archive");

        $requiredParts = [
            '[Content_Types].xml',
            '_rels/.rels',
            'docProps/core.xml',
            'docProps/app.xml',
            'xl/workbook.xml',
            'xl/_rels/workbook.xml.rels',
            'xl/styles.xml',
            'xl/sharedStrings.xml',
            'xl/worksheets/sheet1.xml',
        ];

        foreach ($requiredParts as $part) {
            $xml = $zip->getFromName($part);
            $this->assertNotFalse($xml, "Missing {$part} in {$label}");
            $parsedXml = @simplexml_load_string($xml);
            $this->assertNotFalse($parsedXml, "Invalid XML in {$part} for {$label}");
        }

        $sharedXml = simplexml_load_string((string) $zip->getFromName('xl/sharedStrings.xml'));
        $strings = [];
        foreach ($sharedXml->si as $si) {
            $strings[] = (string) $si->t;
        }

        $sheetXml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $stylesXml = (string) $zip->getFromName('xl/styles.xml');

        $zip->close();
        @unlink($tmp);

        return [
            'strings'       => $strings,
            'joinedStrings' => implode("\n", $strings),
            'sheetXml'      => $sheetXml,
            'stylesXml'     => $stylesXml,
        ];
    }
}


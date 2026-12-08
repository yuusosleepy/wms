<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin
        User::firstOrCreate(
            ['email' => 'superadmin@wms.com'],
            [
                'name'      => 'Super Admin',
                'password'  => 'admin123',
                'role'      => 'super_admin',
                'phone'     => '081234567890',
                'is_active' => true,
            ]
        );

        // Admin Warehouse
        User::firstOrCreate(
            ['email' => 'warehouse@wms.com'],
            [
                'name'      => 'Admin Warehouse',
                'password'  => 'warehouse123',
                'role'      => 'admin_warehouse',
                'phone'     => '082345678901',
                'is_active' => true,
            ]
        );

        // Supervisor
        User::firstOrCreate(
            ['email' => 'supervisor@wms.com'],
            [
                'name'      => 'Supervisor Gudang',
                'password'  => 'supervisor123',
                'role'      => 'supervisor',
                'phone'     => '083456789012',
                'is_active' => true,
            ]
        );

        // Warehouses & Racks
        $whUtama = Warehouse::firstOrCreate(
            ['code' => 'GDG-001'],
            [
                'name'        => 'Gudang Utama',
                'address'     => 'Jl. Industri Utama No. 1, Jakarta',
                'description' => 'Gudang pusat penyimpanan utama',
                'is_active'   => true,
            ]
        );

        $whCabang = Warehouse::firstOrCreate(
            ['code' => 'GDG-002'],
            [
                'name'        => 'Gudang Cabang',
                'address'     => 'Jl. Raya Logistik No. 18, Bekasi',
                'description' => 'Gudang distribusi cabang',
                'is_active'   => true,
            ]
        );

        $racksByCode = [];
        $rackDefs = [
            ['code' => 'RAK-A1', 'name' => 'Rak A1'],
            ['code' => 'RAK-A2', 'name' => 'Rak A2'],
            ['code' => 'RAK-A3', 'name' => 'Rak A3'],
            ['code' => 'RAK-B1', 'name' => 'Rak B1'],
            ['code' => 'RAK-B2', 'name' => 'Rak B2'],
            ['code' => 'RAK-C1', 'name' => 'Rak C1'],
            ['code' => 'RAK-D1', 'name' => 'Rak D1'],
            ['code' => 'RAK-E1', 'name' => 'Rak E1'],
        ];
        foreach ($rackDefs as $rd) {
            $racksByCode[$rd['code']] = Rack::firstOrCreate(
                ['warehouse_id' => $whUtama->id, 'code' => $rd['code']],
                ['name' => $rd['name'], 'is_active' => true]
            );
        }

        Rack::firstOrCreate(
            ['warehouse_id' => $whCabang->id, 'code' => 'RAK-A1'],
            ['name' => 'Rak Cabang A1', 'is_active' => true]
        );

        // Categories
        $categories = [
            ['name' => 'Elektronik', 'description' => 'Peralatan elektronik'],
            ['name' => 'ATK', 'description' => 'Alat tulis kantor'],
            ['name' => 'Sparepart', 'description' => 'Suku cadang mesin'],
            ['name' => 'Peralatan', 'description' => 'Peralatan kerja'],
            ['name' => 'Bahan Baku', 'description' => 'Bahan baku produksi'],
            ['name' => 'Makanan', 'description' => 'Produk makanan'],
            ['name' => 'Minuman', 'description' => 'Produk minuman'],
        ];
        $catMap = [];
        foreach ($categories as $cat) {
            $catMap[$cat['name']] = Category::firstOrCreate(['name' => $cat['name']], $cat)->id;
        }

        // Suppliers
        $suppliers = [
            [
                'code'           => 'SUP001',
                'name'           => 'PT Sumber Makmur',
                'contact_person' => 'Ahmad',
                'phone'          => '021-5555001',
                'email'          => 'info@sumbermakmur.com',
                'address'        => 'Jl. Industri No. 12, Jakarta',
            ],
            [
                'code'           => 'SUP002',
                'name'           => 'CV Berkah Jaya',
                'contact_person' => 'Siti',
                'phone'          => '021-5555002',
                'email'          => 'info@berkahjaya.com',
                'address'        => 'Jl. Raya Bogor No. 45, Bogor',
            ],
            [
                'code'           => 'SUP003',
                'name'           => 'UD Maju Bersama',
                'contact_person' => 'Agus',
                'phone'          => '031-5555003',
                'email'          => 'info@majubersama.com',
                'address'        => 'Jl. Gubeng No. 22, Surabaya',
            ],
        ];
        $supMap = [];
        foreach ($suppliers as $sup) {
            $supMap[$sup['code']] = Supplier::firstOrCreate(['code' => $sup['code']], $sup)->id;
        }

        // Customers
        $customers = [
            [
                'code'           => 'CUST001',
                'name'           => 'PT Nusantara Sejahtera',
                'contact_person' => 'Budi',
                'phone'          => '021-7788001',
                'email'          => 'order@nusantara.co.id',
                'address'        => 'Jl. Sudirman Kav. 10, Jakarta',
            ],
            [
                'code'           => 'CUST002',
                'name'           => 'Toko Bintang Jaya',
                'contact_person' => 'Rina',
                'phone'          => '081299887766',
                'email'          => 'bintangjaya@gmail.com',
                'address'        => 'Jl. Margonda Raya No. 88, Depok',
            ],
        ];
        foreach ($customers as $cust) {
            Customer::firstOrCreate(['code' => $cust['code']], $cust);
        }

        // Products + StockLocations
        $products = [
            ['cat' => 'Elektronik', 'sup' => 'SUP001', 'code' => 'BRG001', 'name' => 'Laptop Dell Inspiron', 'unit' => 'Unit', 'stock' => 20, 'minimum_stock' => 5, 'rack_code' => 'RAK-A1', 'price' => 8500000, 'sell_price' => 9500000],
            ['cat' => 'Elektronik', 'sup' => 'SUP001', 'code' => 'BRG002', 'name' => 'Keyboard Logitech', 'unit' => 'Unit', 'stock' => 8, 'minimum_stock' => 10, 'rack_code' => 'RAK-A2', 'price' => 150000, 'sell_price' => 210000],
            ['cat' => 'Elektronik', 'sup' => 'SUP001', 'code' => 'BRG003', 'name' => 'Mouse Wireless', 'unit' => 'Unit', 'stock' => 0, 'minimum_stock' => 5, 'rack_code' => 'RAK-A2', 'price' => 85000, 'sell_price' => 125000],
            ['cat' => 'Elektronik', 'sup' => 'SUP002', 'code' => 'BRG004', 'name' => 'Monitor Samsung 24"', 'unit' => 'Unit', 'stock' => 12, 'minimum_stock' => 3, 'rack_code' => 'RAK-A3', 'price' => 2200000, 'sell_price' => 2650000],
            ['cat' => 'ATK', 'sup' => 'SUP002', 'code' => 'BRG005', 'name' => 'Kertas HVS A4', 'unit' => 'Rim', 'stock' => 5, 'minimum_stock' => 10, 'rack_code' => 'RAK-B1', 'price' => 55000, 'sell_price' => 70000],
            ['cat' => 'ATK', 'sup' => 'SUP002', 'code' => 'BRG006', 'name' => 'Pulpen Pilot', 'unit' => 'Lusin', 'stock' => 3, 'minimum_stock' => 5, 'rack_code' => 'RAK-B1', 'price' => 35000, 'sell_price' => 48000],
            ['cat' => 'ATK', 'sup' => 'SUP003', 'code' => 'BRG007', 'name' => 'Stapler Besar', 'unit' => 'Pcs', 'stock' => 15, 'minimum_stock' => 5, 'rack_code' => 'RAK-B2', 'price' => 45000, 'sell_price' => 65000],
            ['cat' => 'Sparepart', 'sup' => 'SUP003', 'code' => 'BRG008', 'name' => 'Oli Mesin Shell', 'unit' => 'Liter', 'stock' => 50, 'minimum_stock' => 20, 'rack_code' => 'RAK-C1', 'price' => 75000, 'sell_price' => 95000],
            ['cat' => 'Peralatan', 'sup' => 'SUP003', 'code' => 'BRG009', 'name' => 'Obeng Set', 'unit' => 'Set', 'stock' => 10, 'minimum_stock' => 3, 'rack_code' => 'RAK-D1', 'price' => 120000, 'sell_price' => 165000],
            ['cat' => 'Bahan Baku', 'sup' => 'SUP001', 'code' => 'BRG010', 'name' => 'Kain Katun', 'unit' => 'Meter', 'stock' => 200, 'minimum_stock' => 50, 'rack_code' => 'RAK-E1', 'price' => 25000, 'sell_price' => 38000],
        ];

        foreach ($products as $prod) {
            $rackCode = $prod['rack_code'];
            $catName  = $prod['cat'];
            $supCode  = $prod['sup'];
            unset($prod['rack_code'], $prod['cat'], $prod['sup']);

            $rack = $racksByCode[$rackCode];
            $prod['category_id'] = $catMap[$catName];
            $prod['supplier_id'] = $supMap[$supCode];
            $prod['location']    = "{$whUtama->name} - {$rack->code}";
            $product = Product::firstOrCreate(['code' => $prod['code']], $prod);

            if ($prod['stock'] > 0) {
                StockLocation::firstOrCreate(
                    [
                        'product_id'   => $product->id,
                        'warehouse_id' => $whUtama->id,
                        'rack_id'      => $rack->id,
                    ],
                    ['quantity' => $prod['stock']]
                );
            }
        }
    }
}

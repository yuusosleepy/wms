<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin Gudang',
            'email' => 'admin@wms.com',
            'password' => 'admin123',
            'role' => 'admin',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        // Petugas
        User::create([
            'name' => 'Budi Santoso',
            'email' => 'petugas@wms.com',
            'password' => 'petugas123',
            'role' => 'petugas',
            'phone' => '082345678901',
            'is_active' => true,
        ]);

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
        foreach ($categories as $cat) {
            Category::create($cat);
        }

        // Suppliers
        $suppliers = [
            [
                'code' => 'SUP001',
                'name' => 'PT Sumber Makmur',
                'contact_person' => 'Ahmad',
                'phone' => '021-5555001',
                'email' => 'info@sumbermakmur.com',
                'address' => 'Jl. Industri No. 12, Jakarta',
            ],
            [
                'code' => 'SUP002',
                'name' => 'CV Berkah Jaya',
                'contact_person' => 'Siti',
                'phone' => '021-5555002',
                'email' => 'info@berkahjaya.com',
                'address' => 'Jl. Raya Bogor No. 45, Bogor',
            ],
            [
                'code' => 'SUP003',
                'name' => 'UD Maju Bersama',
                'contact_person' => 'Agus',
                'phone' => '031-5555003',
                'email' => 'info@majubersama.com',
                'address' => 'Jl. Gubeng No. 22, Surabaya',
            ],
        ];
        foreach ($suppliers as $sup) {
            Supplier::create($sup);
        }

        // Products
        $products = [
            ['category_id' => 1, 'supplier_id' => 1, 'code' => 'BRG001', 'name' => 'Laptop Dell Inspiron', 'unit' => 'Unit', 'stock' => 20, 'minimum_stock' => 5, 'location' => 'Rak A1', 'price' => 8500000],
            ['category_id' => 1, 'supplier_id' => 1, 'code' => 'BRG002', 'name' => 'Keyboard Logitech', 'unit' => 'Unit', 'stock' => 8, 'minimum_stock' => 10, 'location' => 'Rak A2', 'price' => 150000],
            ['category_id' => 1, 'supplier_id' => 1, 'code' => 'BRG003', 'name' => 'Mouse Wireless', 'unit' => 'Unit', 'stock' => 0, 'minimum_stock' => 5, 'location' => 'Rak A2', 'price' => 85000],
            ['category_id' => 1, 'supplier_id' => 2, 'code' => 'BRG004', 'name' => 'Monitor Samsung 24"', 'unit' => 'Unit', 'stock' => 12, 'minimum_stock' => 3, 'location' => 'Rak A3', 'price' => 2200000],
            ['category_id' => 2, 'supplier_id' => 2, 'code' => 'BRG005', 'name' => 'Kertas HVS A4', 'unit' => 'Rim', 'stock' => 5, 'minimum_stock' => 10, 'location' => 'Rak B1', 'price' => 55000],
            ['category_id' => 2, 'supplier_id' => 2, 'code' => 'BRG006', 'name' => 'Pulpen Pilot', 'unit' => 'Lusin', 'stock' => 3, 'minimum_stock' => 5, 'location' => 'Rak B1', 'price' => 35000],
            ['category_id' => 2, 'supplier_id' => 3, 'code' => 'BRG007', 'name' => 'Stapler Besar', 'unit' => 'Pcs', 'stock' => 15, 'minimum_stock' => 5, 'location' => 'Rak B2', 'price' => 45000],
            ['category_id' => 3, 'supplier_id' => 3, 'code' => 'BRG008', 'name' => 'Oli Mesin Shell', 'unit' => 'Liter', 'stock' => 50, 'minimum_stock' => 20, 'location' => 'Rak C1', 'price' => 75000],
            ['category_id' => 4, 'supplier_id' => 3, 'code' => 'BRG009', 'name' => 'Obeng Set', 'unit' => 'Set', 'stock' => 10, 'minimum_stock' => 3, 'location' => 'Rak D1', 'price' => 120000],
            ['category_id' => 5, 'supplier_id' => 1, 'code' => 'BRG010', 'name' => 'Kain Katun', 'unit' => 'Meter', 'stock' => 200, 'minimum_stock' => 50, 'location' => 'Rak E1', 'price' => 25000],
        ];
        foreach ($products as $prod) {
            Product::create($prod);
        }
    }
}

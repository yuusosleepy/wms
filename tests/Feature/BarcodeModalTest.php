<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_index_and_show_render_barcode_popup_modal_without_page_navigation(): void
    {
        $user = User::factory()->create([
            'role'      => 'super_admin',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Elektronik']);

        $product = Product::create([
            'category_id'   => $category->id,
            'code'          => 'BRG011',
            'name'          => 'Laptop Asus ROG Strix SCAR 18',
            'unit'          => 'unit',
            'stock'         => 10,
            'minimum_stock' => 2,
            'price'         => 100000000,
            'sell_price'    => 100000000,
            'is_active'     => true,
        ]);

        foreach ([route('products.index'), route('products.show', $product)] as $url) {
            $response = $this->actingAs($user)->get($url);

            $response->assertOk();
            $response->assertSee('id="barcodeModal"', false);
            $response->assertSee('openBarcodeModal(this)', false);
            $response->assertSee('closeBarcodeModal()', false);
            $response->assertSee('printBarcodeModal()', false);
            $response->assertSee('id="barcode-svg-' . $product->id . '"', false);
            $response->assertSee('Cetak Label Barang', false);
            $response->assertSee('Tutup', false);
            $response->assertDontSee('href="' . route('products.print-label', $product) . '"', false);
        }
    }
}


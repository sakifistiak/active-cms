<?php

namespace Tests\Unit\Usoms;

use Tests\TestCase;
use App\Models\Product;
use App\Addons\Usoms\Services\StockManagerService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_purchase_updates_wac_correctly()
    {
        // 1. Setup Initial Product: 10 qty, 100 cost
        $product = Product::create([
            'name' => 'Test Product',
            'current_stock' => 10,
            'purchase_price' => 100,
            'unit_price' => 200 // Selling price
        ]);

        $service = new StockManagerService();

        // 2. Add Purchase: 10 qty at 120 cost
        // Formula: ((10*100) + (10*120)) / 20 = (1000 + 1200) / 20 = 2200 / 20 = 110
        $result = $service->addPurchase($product, 10, 120);

        $this->assertTrue($result['success']);
        
        $product->refresh();
        $this->assertEquals(20, $product->current_stock);
        $this->assertEquals(110, $product->purchase_price);
        
        $this->assertDatabaseHas('usoms_stock_logs', [
            'product_id' => $product->id,
            'type' => 'purchase_restock',
            'unit_cost' => 120
        ]);
    }

    public function test_stock_adjustment_does_not_change_cost()
    {
        // 1. Setup: 20 qty, 110 cost
        $product = Product::create([
            'name' => 'Test Product',
            'current_stock' => 20,
            'purchase_price' => 110,
            'unit_price' => 200
        ]);

        $service = new StockManagerService();

        // 2. Adjust: Remove 1 due to damage
        $result = $service->adjustStock($product, -1, 'Damaged', 'damage_adjustment');

        $this->assertTrue($result['success']);

        $product->refresh();
        $this->assertEquals(19, $product->current_stock);
        $this->assertEquals(110, $product->purchase_price); // Cost should NOT change

         $this->assertDatabaseHas('usoms_stock_logs', [
            'product_id' => $product->id,
            'type' => 'damage_adjustment',
            'adjustment_qty' => -1
        ]);
    }
}

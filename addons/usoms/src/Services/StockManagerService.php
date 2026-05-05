<?php

namespace Addons\Usoms\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class StockManagerService
{
    /**
     * Add Purchase (Restock with Costing)
     * implements Weighted Average Cost (WAC)
     */
    public function addPurchase(Product $product, float $qty, float $newCost, string $variantInfo = null)
    {
        return DB::transaction(function () use ($product, $qty, $newCost, $variantInfo) {
            // Lock the product row for update
            $product = Product::lockForUpdate()->find($product->id);
            
            // Fix: Use Sum of Variants as source of truth if they exist, to match UI
            $currentQty = $product->current_stock;
            if ($product->stocks()->exists()) {
                $currentQty = $product->stocks()->sum('qty');
            }
            
            $currentCost = $product->purchase_price;

            // WAC Formula: ((Old Qty * Old Cost) + (New Qty * New Cost)) / Total Qty
            $totalValue = ($currentQty * $currentCost) + ($qty * $newCost);
            $totalQty = $currentQty + $qty;

            // Avoid division by zero
            $newAvgCost = $totalQty > 0 ? round($totalValue / $totalQty, 2) : $newCost;

            // Update Product
            $product->current_stock = $totalQty;
            $product->purchase_price = $newAvgCost;
            $product->save();

            // Log Transaction
            DB::table('usoms_stock_logs')->insert([
                'product_id' => $product->id,
                'variant_info' => $variantInfo,
                'previous_qty' => $currentQty,
                'new_qty' => $totalQty,
                'adjustment_qty' => $qty,
                'unit_cost' => $newCost, // Log the cost of THIS purchase
                'type' => 'purchase_restock',
                'reason' => 'New Purchase',
                'user_id' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Sync with ProductStock (Variants)
            if ($product->stocks()->exists()) {
                 // If SINGLE variant, sync directly (covers most simple cases where cache was out of sync)
                 if ($product->stocks()->count() == 1) {
                     $stock = $product->stocks()->first();
                     $stock->qty = $totalQty;
                     $stock->save();
                 }
            }

            return [
                'success' => true,
                'new_stock' => $totalQty,
                'new_cost' => $newAvgCost
            ];
        });
    }

    /**
     * Stock Adjustment (Correction/Damage)
     * ONLY updates current_stock. purchase_price remains unchanged.
     */
    public function adjustStock(Product $product, float $qty, string $reason, string $type, string $variantInfo = null)
    {
        // Enforce Type
        if (!in_array($type, ['damage_adjustment', 'manual_correction'])) {
            throw new \Exception("Invalid Adjustment Type");
        }

        return DB::transaction(function () use ($product, $qty, $reason, $type, $variantInfo) {
             // Lock the product row for update
             $product = Product::lockForUpdate()->find($product->id);

             // Fix: Use Sum of Variants as source of truth
             $currentQty = $product->current_stock;
             if ($product->stocks()->exists()) {
                 $currentQty = $product->stocks()->sum('qty');
             }

             $newQty = $currentQty + $qty; // qty can be negative for damage

             if ($newQty < 0) {
                 throw new \Exception("Stock cannot be negative");
             }

             // Update Stock ONLY
             $product->current_stock = $newQty;
             $product->save();

             // Sync with ProductStock (Variants)
            if ($product->stocks()->exists() && $product->stocks()->count() == 1) {
                 $stock = $product->stocks()->first();
                 $stock->qty = $newQty;
                 $stock->save();
            }

             // Log Transaction
             DB::table('usoms_stock_logs')->insert([
                'product_id' => $product->id,
                'variant_info' => $variantInfo,
                'previous_qty' => $currentQty,
                'new_qty' => $newQty,
                'adjustment_qty' => $qty,
                'unit_cost' => null, // No cost change
                'type' => $type,
                'reason' => $reason,
                'user_id' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'success' => true,
                'new_stock' => $newQty
            ];
        });
    }
    public function getLowStockCount($threshold = 10)
    {
        // 1. Simple Products (No Variants): Rely on current_stock
        $simpleLowCount = Product::where('published', 1)
            ->doesntHave('stocks')
            ->where('current_stock', '<', $threshold)
            ->count();

        // 2. Variant Products: Check SUM of variant quantities
        $variantLowCount = Product::where('published', 1)
            ->has('stocks')
            ->withSum('stocks', 'qty')
            ->get()
            ->filter(function ($product) use ($threshold) {
                return $product->stocks_sum_qty < $threshold;
            })
            ->count();
            
        return $simpleLowCount + $variantLowCount;
    }
}

<?php

namespace Addons\Usoms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product; // Assuming core product model
use Illuminate\Support\Facades\DB;
use Addons\Usoms\Services\StockManagerService;

class StockController extends Controller
{
    protected $stockService;

    public function __construct(StockManagerService $stockService)
    {
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        $sort_search = null;
        $products = Product::with('stocks')->orderBy('created_at', 'desc');

        if ($request->has('search')) {
            $sort_search = $request->search;
            $products = $products->where('name', 'like', '%'.$sort_search.'%');
        }

        $products = $products->paginate(15);

        return view('usoms::stock.index', compact('products', 'sort_search'));
    }

    // Modal view for purchase
    public function getPurchaseModal(Request $request)
    {
        $product = Product::findOrFail($request->id);
        return view('usoms::stock.partials.purchase_modal', compact('product'));
    }

    // Modal view for adjustment
    public function getAdjustmentModal(Request $request)
    {
        $product = Product::findOrFail($request->id);
        return view('usoms::stock.partials.adjustment_modal', compact('product'));
    }

    public function storePurchase(Request $request)
    {
        $request->validate([
            'product_id' => 'required',
            'qty' => 'required|numeric|min:1',
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $product = Product::findOrFail($request->product_id);
        
        try {
            $this->stockService->addPurchase($product, $request->qty, $request->unit_cost);
            flash('Stock purchased and WAC updated successfully')->success();
        } catch (\Exception $e) {
            flash('Error updating stock: ' . $e->getMessage())->error();
        }

        return back();
    }

    public function storeAdjustment(Request $request)
    {
        $request->validate([
            'product_id' => 'required',
            'qty' => 'required|numeric', // Can be negative for damage? No, logic handles removal.
            'type' => 'required|in:damage_adjustment,manual_correction',
        ]);

        $product = Product::findOrFail($request->product_id);

        try {
            $qty = $request->qty;
            if ($request->type == 'damage_adjustment') {
                // User enters positive lost qty, we negate it
                $qty = -1 * abs($qty);
            } elseif ($request->type == 'manual_correction') {
                // User enters new total stock, we calculate diff
                $qty = $qty - $product->current_stock;
            }

            $this->stockService->adjustStock($product, $qty, $request->reason ?? '', $request->type);
            flash('Stock adjusted successfully')->success();
        } catch (\Exception $e) {
            flash('Error adjusting stock: ' . $e->getMessage())->error();
        }

        return back();
    }
    public function getLowStockCount()
    {
        $count = $this->stockService->getLowStockCount(10);
        return response()->json(['count' => $count]);
    }
}

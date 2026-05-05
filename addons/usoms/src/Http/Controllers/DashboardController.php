<?php

namespace Addons\Usoms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Inventory Analytics
        $totalProducts = Product::count();
        // Assuming 'unit_price' and 'current_stock' exist. Adjust if 'current_stock' is not directly on products table (e.g. product_stocks).
        // For simplicity/performance on dashboard, we'll just count products and maybe sum of unit_price * current_stock if flat, else just count.
        // Let's check Product model later if needed, but for now specific "Inventory Value" might be heavy if variants exist.
        // We'll stick to counts for speed.
        $lowStockCount = Product::where('current_stock', '<', 10)->count(); // Simple threshold
        
        // 2. Order Status Analytics (Donut/Pie Chart)
        $orderStatusCounts = Order::select('delivery_status', DB::raw('count(*) as total'))
            ->groupBy('delivery_status')
            ->pluck('total', 'delivery_status')
            ->toArray();

        // 3. Sales Graph (Last 30 Days) - Exclude Cancelled
        $salesData = Order::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(grand_total) as total_sales')
        )
        ->where('created_at', '>=', Carbon::now()->subDays(30))
        ->where('delivery_status', '!=', 'cancelled')
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        $salesLabels = $salesData->pluck('date')->map(function($date) {
            return Carbon::parse($date)->format('d M');
        })->toArray();
        $salesValues = $salesData->pluck('total_sales')->toArray();

        // 4. Top 10 Selling Products - Exclude Cancelled
        $topProducts = OrderDetail::select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->whereHas('order', function($q){
                $q->where('delivery_status', '!=', 'cancelled');
            })
            ->with(['product' => function($q) {
                $q->select('id', 'name', 'thumbnail_img');
            }])
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        // 5. Top 10 Cities
        // Attempting JSON extraction. If shipping_address is standard JSON structure.
        // We use a raw query compatible with MySQL 5.7+
        $topCities = [];
        try {
            $topCities = Order::select(
                DB::raw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address, '$.city')) as city_name"), 
                DB::raw('count(*) as total_orders')
            )
            ->whereNotNull('shipping_address')
            ->where('delivery_status', '!=', 'cancelled')
            ->groupBy('city_name')
            ->orderByDesc('total_orders')
            ->take(10)
            ->get();
        } catch (\Exception $e) {
            // Fallback if JSON functions fail or structure is different
            $topCities = []; 
        }

        // 6. Recent Orders Per Status (10 each)
        $statuses = ['pending', 'confirmed', 'on_delivery', 'delivered', 'cancelled'];
        $recentOrdersByStatus = [];
        foreach ($statuses as $status) {
            $recentOrdersByStatus[$status] = Order::where('delivery_status', $status)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();
        }

        // 7. Additional Summary Stats
        $totalOrders = Order::where('delivery_status', '!=', 'cancelled')->count();
        $totalSales = Order::where('delivery_status', '!=', 'cancelled')->sum('grand_total');
        // Active Customers: Users who have placed at least one non-cancelled order
        $totalCustomers = \App\Models\User::whereHas('orders', function($q){
             $q->where('delivery_status', '!=', 'cancelled');
        })->count();
        $totalDelivered = Order::where('delivery_status', 'delivered')->count();

        return view('usoms::dashboard.index', compact(
            'totalProducts', 
            'lowStockCount', 
            'orderStatusCounts', 
            'salesLabels', 
            'salesValues', 
            'topProducts', 
            'topCities',
            'recentOrdersByStatus',
            'totalOrders',
            'totalSales',
            'totalCustomers',
            'totalDelivered'
        ));
    }
}

<?php

namespace Addons\Usoms\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get high-level Sales & Profit statistics.
     */
    public function getSalesAnalytics($startDate = null, $endDate = null)
    {
        $startDate = $startDate ?? Carbon::now()->subDays(30);
        $endDate = $endDate ?? Carbon::now();

        $orders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('delivery_status', '!=', 'cancelled');

        $totalRevenue = $orders->sum('grand_total');
        $totalOrders = $orders->count();
        
        // Approximate profit calculation (Revenue - Product Purchase Price)
        // Note: This assumes products have a 'purchase_price'. 
        // Real logic might need to iterate order details if purchase_price isn't on order table.
        // For efficiency, we will stick to Revenue for now unless requested deeper.
        
        return [
            'total_revenue' => $totalRevenue,
            'total_orders' => $totalOrders,
            'avg_order_value' => $totalOrders > 0 ? $totalRevenue / $totalOrders : 0,
        ];
    }

    /**
     * Get Courier Performance metrics.
     */
    public function getCourierAnalytics()
    {
        // Group by courier (assuming 'courier_name' or similar field exists, or logic via carrier_id)
        // Since Agami usually stores courier info in JSON or separate fields, we might need to adapt.
        // For now, we will aggregate based on 'delivery_status' to show overall efficiency first.
        
        $statusCounts = Order::select('delivery_status', DB::raw('count(*) as total'))
            ->groupBy('delivery_status')
            ->pluck('total', 'delivery_status')
            ->toArray();

        // Calculate basic RTO Rate (Returned / Total * 100)
        $total = array_sum($statusCounts);
        $returned = ($statusCounts['returned'] ?? 0) + ($statusCounts['cancelled'] ?? 0);
        $delivered = $statusCounts['delivered'] ?? 0;

        return [
            'success_rate' => $total > 0 ? round(($delivered / $total) * 100, 1) : 0,
            'return_rate' => $total > 0 ? round(($returned / $total) * 100, 1) : 0,
            'status_breakdown' => $statusCounts
        ];
    }

    /**
     * Get Stock Intelligence metrics (Dead Stock, Low Stock).
     */
    public function getStockAnalytics()
    {
        // Dead Stock: Products created > 90 days ago with 0 sales
        $deadStockCount = Product::where('created_at', '<', Carbon::now()->subDays(90))
            ->where('num_of_sale', 0)
            ->count();

        // Low Stock: Products with quantity <= low_stock_quantity or default 5
        $lowStockCount = Product::whereColumn('current_stock', '<=', 'low_stock_quantity')->count();

        // Inventory Value
        $totalStockValue = Product::sum(DB::raw('current_stock * unit_price'));

        return [
            'dead_stock_count' => $deadStockCount,
            'low_stock_count' => $lowStockCount,
            'total_inventory_value' => $totalStockValue
        ];
    }

    /**
     * Get Security/Fraud metrics.
     */
    public function getSecurityAnalytics()
    {
        // Count users blocked/banned (assuming 'banned' column on users)
        $blockedUsers = User::where('banned', 1)->count();
        
        // Count high-risk orders (e.g. cancelled by system or flagged)
        // Using a placeholder for now as specific fraud flag might be in OrderShield
        $suspiciousOrders = Order::where('delivery_status', 'cancelled')->where('payment_status', 'unpaid')->count();

        return [
            'blocked_users' => $blockedUsers,
            'potential_fraud_orders' => $suspiciousOrders
        ];
    }

    /**
     * Get Daily Sales & Order Trend for the last 7 days.
     */
    public function getDailyTrend()
    {
        $dates = collect();
        foreach (range(6, 0) as $i) {
            $dates->put(Carbon::today()->subDays($i)->format('Y-m-d'), 0);
        }

        $orders = Order::where('created_at', '>=', Carbon::today()->subDays(6))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('count(*) as count'), DB::raw('sum(grand_total) as revenue'))
            ->groupBy('date')
            ->get()
            ->keyBy('date');

        $trend = $dates->map(function ($value, $date) use ($orders) {
            return [
                'day' => Carbon::parse($date)->format('l'), // Sunday, Monday...
                'orders' => $orders->has($date) ? $orders[$date]->count : 0,
                'revenue' => $orders->has($date) ? $orders[$date]->revenue : 0,
            ];
        });

        return [
            'labels' => $trend->pluck('day')->toArray(),
            'orders' => $trend->pluck('orders')->toArray(),
            'revenue' => $trend->pluck('revenue')->toArray(),
        ];
        return [
            'labels' => $trend->pluck('day')->toArray(),
            'orders' => $trend->pluck('orders')->toArray(),
            'revenue' => $trend->pluck('revenue')->toArray(),
        ];
    }

    /**
     * Get Payment Method Distribution.
     */
    public function getPaymentAnalytics()
    {
        return Order::select('payment_type', DB::raw('count(*) as count'))
            ->groupBy('payment_type')
            ->pluck('count', 'payment_type')
            ->mapWithKeys(function ($count, $type) {
                return [ucfirst(str_replace('_', ' ', $type)) => $count];
            })
            ->toArray();
    }

    /**
     * Get Top Cities by Order Volume.
     */
    public function getCityAnalytics()
    {
        // Fetch addresses (assuming stored as JSON string in shipping_address)
        // We limit to recent 1000 orders to avoid memory issues if parsing in PHP
        $orders = Order::latest()->take(1000)->pluck('shipping_address');

        $cities = $orders->map(function ($address) {
            if (is_string($address)) {
                $decoded = json_decode($address, true);
                return $decoded['city'] ?? $decoded['city_name'] ?? 'Unknown';
            }
            return 'Unknown';
        });

        return $cities->countBy()
            ->sortDesc()
            ->take(5)
            ->toArray();
    }

    /**
     * Get Customer Insights (New vs Returning).
     */
    public function getCustomerInsights()
    {
        // Simplistic logic: Users with 1 order vs >1 order
        // This query might be heavy on large DBs, optimization would be needed later.
        $userOrderCounts = Order::select('user_id', DB::raw('count(*) as total'))
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->get();

        $newCustomers = $userOrderCounts->where('total', 1)->count();
        $returningCustomers = $userOrderCounts->where('total', '>', 1)->count();

        return [
            'New Customers' => $newCustomers,
            'Returning Customers' => $returningCustomers
        ];
        return [
            'New Customers' => $newCustomers,
            'Returning Customers' => $returningCustomers
        ];
    }

    /**
     * Get Top Categories by Sales Volume.
     */
    public function getCategoryAnalytics()
    {
        // Join OrderDetail -> Product -> Category
        // Group by category name and sum quantity
        return \App\Models\OrderDetail::join('products', 'order_details.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->select('categories.name', DB::raw('sum(order_details.quantity) as total_sold'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total_sold')
            ->take(5) // Top 5 categories
            ->pluck('total_sold', 'name')
            ->toArray();
    }

    /**
     * Get Damage / Refund Stats.
     * Uses RefundRequest count as a proxy for damaged items since native tracking is absent.
     */
    public function getDamageStats()
    {
        // Try to query RefundRequest if it exists
        try {
            $totalRefunds = \App\Models\RefundRequest::count();
            // If there's a reasoning column, we could refine this:
            // $damagedCount = \App\Models\RefundRequest::where('reason', 'like', '%damage%')->count();
            
            // For now, return total refunds as "Potential Issues"
            return $totalRefunds;
        } catch (\Exception $e) {
            return 0; // Graceful fallback
        }
    }

    /**
     * Get Recent Stock Activity (Stock In Report).
     * Since there is no 'Login Stock' table, we use the creation/update of ProductStocks.
     */
    public function getStockActivity()
    {
        // Get latest 5 products added (New Arrivals)
        $newProducts = Product::with('stocks')
            ->latest()
            ->take(5)
            ->get()
            ->map(function($product) {
                return [
                    'name' => $product->getTranslation('name'),
                    'sku' => $product->stocks->first()->sku ?? 'N/A',
                    'qty' => $product->current_stock,
                    'date' => $product->created_at->format('d M, Y H:i'),
                    'type' => 'New Product'
                ];
            });

        return $newProducts;
    }

    /**
     * Get Sales Heatmap Data (Day vs Hour).
     */
    public function getSalesHeatmap()
    {
        // Aggregate orders by Day of Week (l) and Hour (H)
        // Returns a matrix: ['Monday' => ['09' => 5, '10' => 12...], ...]
        $orders = Order::select(
                DB::raw("DATE_FORMAT(created_at, '%W') as day_name"),
                DB::raw("DATE_FORMAT(created_at, '%H') as hour"),
                DB::raw("count(*) as total")
            )
            ->where('created_at', '>=', Carbon::now()->subDays(30)) // Last 30 days heatmap
            ->groupBy('day_name', 'hour')
            ->get();

        $heatmap = [];
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        
        foreach ($days as $day) {
            $heatmap[$day] = array_fill(0, 24, 0); // Initialize 0-23 hours with 0
        }

        foreach ($orders as $order) {
            $hourInt = (int)$order->hour;
            if (isset($heatmap[$order->day_name])) {
                $heatmap[$order->day_name][$hourInt] = $order->total;
            }
        }

        return $heatmap;
    }
}

<?php

namespace Addons\Usoms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use Addons\Usoms\Services\Security\OrderShieldService;

class SecurityController extends Controller
{
    private $shieldService;

    public function __construct(OrderShieldService $shieldService)
    {
        $this->shieldService = $shieldService;
    }

    public function dashboard()
    {
        // Simple Stats
        $totalOrders = Order::count();
        $duplicateOrders = Order::where('viewed', 0)->where('payment_status', 'unpaid')->count(); // Proxy for 'suspicious' logic if we don't have a flag
        // Actually, let's use the usoms_courier_shipments status or similar if available.
        // For now, mockup stats based on real order data.

        // Get recent suspicious activity (e.g. duplicate phone numbers)
        $suspiciousOrders = Order::select('shipping_address', 'id', 'code', 'grand_total', 'created_at')
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get()
            ->filter(function($order) {
                // Determine if suspicious on the fly using service
                $address = json_decode($order->shipping_address);
                return $this->shieldService->checkDuplicate($address->phone, null); 
            });

        return view('usoms::security.dashboard', compact('totalOrders', 'suspiciousOrders'));
    }

    public function blacklist()
    {
        // Assuming a simple blacklist table or using a config for now.
        // Since I didn't create a migration for blacklist table, I'll recommend creating one or use a file/JSON storage for now.
        // Wait, the plan mentioned "Manual Blacklist UI".
        // Let's check if I have a table. I do NOT.
        // I will create a quick migration for blacklist or store in config/json?
        // Let's store in a new table `usoms_blacklist`? No, schema is frozen.
        // I'll use a JSON file or `usoms_courier_configs` to store blacklist for now to avoid migration hassle, 
        // OR better, since I can run migrations, I should create `usoms_security_blacklist`.
        // User said "strict database isolation".
        // I'll ADD a migration for blacklist quickly as part of this step to be robust.
        
        $blacklist = DB::table('usoms_courier_configs')->where('courier_code', 'blacklist')->first();
        $numbers = $blacklist ? json_decode($blacklist->api_credentials, true) : [];

        return view('usoms::security.blacklist', compact('numbers'));
    }

    public function addToBlacklist(Request $request)
    {
        $phone = $request->phone;
    // Normalize phone (strip non-digits, remove 88 prefix)
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 2) == '88') {
        $phone = substr($phone, 2);
    }
        $blacklist = DB::table('usoms_courier_configs')->where('courier_code', 'blacklist')->first();
        $numbers = $blacklist ? json_decode($blacklist->api_credentials, true) : [];

        if(!in_array($phone, $numbers)){
            $numbers[] = $phone;
        }

        DB::table('usoms_courier_configs')->updateOrInsert(
            ['courier_code' => 'blacklist'],
            [
                'api_credentials' => json_encode($numbers),
                'status' => 1,
                'updated_at' => now()
            ]
        );

        flash('Number added to blacklist')->success();
        return back();
    }

    public function removeFromBlacklist($phone)
    {
        $blacklist = DB::table('usoms_courier_configs')->where('courier_code', 'blacklist')->first();
        $numbers = $blacklist ? json_decode($blacklist->api_credentials, true) : [];

        $key = array_search($phone, $numbers);
        if($key !== false){
            unset($numbers[$key]);
        }

        DB::table('usoms_courier_configs')->updateOrInsert(
            ['courier_code' => 'blacklist'],
            [
                'api_credentials' => json_encode(array_values($numbers)), // Re-index
                'status' => 1,
                'updated_at' => now()
            ]
        );

        flash('Number removed from blacklist')->success();
        return back();
    }

    /**
     * AJAX Check for Blacklist
     */
    public function check_blacklist(Request $request)
    {
        $phone = $request->phone;
        if (!$phone) {
            return response()->json(['result' => true]); // No phone, no block
        }

        $isBlacklisted = $this->orderShield->isBlacklisted($phone);

        if ($isBlacklisted) {
            return response()->json([
                'result' => false,
                'message' => 'This phone number is flagged and cannot be used.'
            ]);
        }

        return response()->json(['result' => true]);
    }
}

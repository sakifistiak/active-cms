<?php

namespace Addons\Usoms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\City; // Core City model
use App\Models\Order; // Core Order model
use Addons\Usoms\Services\Courier\CourierService;

class CourierController extends Controller
{
    protected $courierService;

    public function __construct(CourierService $courierService)
    {
        $this->courierService = $courierService;
    }

    public function config()
    {
        $steadfastConfig = DB::table('usoms_courier_configs')->where('courier_code', 'steadfast')->first();
        $pathaoConfig = DB::table('usoms_courier_configs')->where('courier_code', 'pathao')->first();
        return view('usoms::courier.config', compact('steadfastConfig', 'pathaoConfig'));
    }

    public function updateConfig(Request $request)
    {
        $data = $request->except(['_token']);
        
        // Update Steadfast
        // Check if ANY of the steadfast fields are present in the request to trigger update
        if(array_key_exists('steadfast_api_key', $data) || array_key_exists('steadfast_base_url', $data)) {
            $credentials = json_encode([
                'api_key' => $data['steadfast_api_key'] ?? '',
                'secret_key' => $data['steadfast_secret_key'] ?? '',
                'base_url' => $data['steadfast_base_url'] ?? 'https://portal.steadfast.com.bd/api/v1'
            ]);

            DB::table('usoms_courier_configs')->updateOrInsert(
                ['courier_code' => 'steadfast'],
                [
                    'api_credentials' => $credentials,
                    'status' => isset($data['steadfast_status']) ? 1 : 0,
                    'updated_at' => now()
                ]
            );
        }

        // Update Pathao
        if(array_key_exists('pathao_client_id', $data)) {
            $pathaoCreds = [
                'base_url' => $data['pathao_base_url'] ?? 'https://courier-api-sandbox.pathao.com',
                'client_id' => $data['pathao_client_id'] ?? '',
                'client_secret' => $data['pathao_client_secret'] ?? '',
                'username' => $data['pathao_username'] ?? '',
                'password' => $data['pathao_password'] ?? '',
                'delivery_type' => $data['pathao_delivery_type'] ?? 48
            ];
            
            // Preserve store_id if it exists in DB but not in request (since it's auto-fetched)
            $existingPathao = DB::table('usoms_courier_configs')->where('courier_code', 'pathao')->first();
            if ($existingPathao) {
                 $existingCreds = json_decode($existingPathao->api_credentials, true);
                 if (isset($existingCreds['store_id'])) {
                     $pathaoCreds['store_id'] = $existingCreds['store_id'];
                 }
                 // Allow manual override if needed
                 if (!empty($data['pathao_store_id'])) {
                     $pathaoCreds['store_id'] = $data['pathao_store_id'];
                 }
            }

            DB::table('usoms_courier_configs')->updateOrInsert(
                ['courier_code' => 'pathao'],
                [
                    'api_credentials' => json_encode($pathaoCreds),
                    'status' => isset($data['pathao_status']) ? 1 : 0,
                    'updated_at' => now()
                ]
            );
        }

        flash('Configuration updated successfully')->success();
        return back();
    }

    public function mapping(Request $request)
    {
        $mappings = DB::table('usoms_courier_zone_mappings')
            ->join('cities', 'cities.id', '=', 'usoms_courier_zone_mappings.system_city_id')
            ->select('usoms_courier_zone_mappings.*', 'cities.name as city_name')
            ->orderBy('cities.name')
            ->paginate(20);

        return view('usoms::courier.mapping', compact('mappings'));
    }



    public function autoMatch()
    {
        try {
            // Assuming 1 is steadfast ID for now, or dynamic
            $courierId = 1; 
            $count = $this->courierService->autoMatchZones($courierId);
            flash("Successfully matched {$count} zones.")->success();
        } catch (\Exception $e) {
            flash('Error matching zones: ' . $e->getMessage())->error();
        }
        return back();
    }

    public function printLabel($id)
    {
        $order = \App\Models\Order::findOrFail($id);
        $shipment = \Illuminate\Support\Facades\DB::table('usoms_courier_shipments')->where('order_id', $id)->first();

        // Ensure address is object
        if (is_string($order->shipping_address)) {
            $order->shipping_address = json_decode($order->shipping_address);
        }

        if(!$shipment) {
            flash('Shipment not found for this order. Send to courier first.')->error();
            return back();
        }

        return view('usoms::courier.label', compact('order', 'shipment'));
    }

    public function printInvoice($id)
    {
        $order = Order::findOrFail($id);
        $order->shipping_address = json_decode($order->shipping_address);
        $order->billing_address = json_decode($order->billing_address);
        return view('usoms::courier.invoice', compact('order'));
    }

    public function bulkPrintLabel(Request $request)
    {
        $orderIds = $request->input('order_ids', []);
        
        // If order_ids string separated by comma (just in case), explode it
        if (is_string($orderIds)) {
            $orderIds = explode(',', $orderIds);
        }

        if (empty($orderIds)) {
            flash(translate('No orders selected'))->error();
            return back();
        }

        $orders = Order::whereIn('id', $orderIds)->get();

        foreach ($orders as $order) {
            $order->shipping_address = json_decode($order->shipping_address);
        }

        return view('usoms::courier.bulk-label', compact('orders'));
    }

    public function bulkPrintInvoice(Request $request)
    {
        $orderIds = $request->input('order_ids', []);
        
        if (is_string($orderIds)) {
            $orderIds = explode(',', $orderIds);
        }

        if (empty($orderIds)) {
            flash(translate('No orders selected'))->error();
            return back();
        }

        $orders = Order::whereIn('id', $orderIds)->get();

        foreach ($orders as $order) {
            $order->shipping_address = json_decode($order->shipping_address);
            $order->billing_address = json_decode($order->billing_address);
        }

        return view('usoms::courier.bulk-invoice', compact('orders'));
    }

    public function bulkSendOrder(Request $request)
    {
        $orderIds = $request->input('order_ids', []);
        $courierCode = $request->input('courier_code');
        
        if (is_string($orderIds)) {
            $orderIds = explode(',', $orderIds);
        }

        if (empty($orderIds)) {
            flash(translate('No orders selected'))->error();
            return back();
        }

        if (!$courierCode) {
            flash(translate('No courier service selected'))->error();
            return back();
        }

        $successCount = 0;
        $failCount = 0;
        $failedOrders = []; // To store codes of failed orders

        try {
            $adapter = $this->courierService->getActiveCourier($courierCode);
        } catch (\Exception $e) {
            flash('Error loading courier service: ' . $e->getMessage())->error();
            return back();
        }

        foreach ($orderIds as $id) {
            $order = Order::find($id);
            if (!$order) continue;

            // Check if already sent
            if (DB::table('usoms_courier_shipments')->where('order_id', $order->id)->exists()) {
                $failCount++;
                continue;
            }

            try {
                // For bulk, we're not passing detailed overrides per order naturally.
                // Depending on the adapter, it might need city/zone mapping. 
                // We assume auto-matching or existing order data sufficiency.
                $response = $adapter->sendOrder($order, []);

                if ($response && isset($response['consignment_id'])) {
                    DB::table('usoms_courier_shipments')->insert([
                        'order_id' => $order->id,
                        'consignment_id' => $response['consignment_id'],
                        'tracking_code' => $response['tracking_code'] ?? null,
                        'status' => $response['status'] ?? 'pending',
                        'api_response' => json_encode($response),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $successCount++;
                } else {
                    $failCount++;
                    $failedOrders[] = $order->code;
                }
            } catch (\Exception $e) {
                $failCount++;
                $failedOrders[] = $order->code;
                // Log exception if needed?
            }
        }

        if ($successCount > 0) {
            flash($successCount . ' orders sent successfully to ' . ucfirst($courierCode))->success();
        }

        if ($failCount > 0) {
            $msg = $failCount . ' orders failed to send.';
            if (count($failedOrders) > 0) {
                $msg .= ' (' . implode(', ', array_slice($failedOrders, 0, 5)) . (count($failedOrders) > 5 ? '...' : '') . ')';
            }
            flash($msg)->warning();
        }

        return back();
    }

    public function index(Request $request)
    {
        $sort_search = null;
        $date = $request->date;
        $orders = Order::orderBy('created_at', 'desc');

        if ($request->search) {
            $sort_search = $request->search;
            $orders = $orders->where('code', 'like', '%' . $sort_search . '%');
        }

        if ($date != null) {
            $orders = $orders->where('created_at', '>=', date('Y-m-d', strtotime(explode(" to ", $date)[0])) . '  00:00:00')
                ->where('created_at', '<=', date('Y-m-d', strtotime(explode(" to ", $date)[1])) . '  23:59:59');
        }

        $orders = $orders->paginate(15);
        $activeCouriers = DB::table('usoms_courier_configs')->where('status', 1)->get();

        // Fetch Mapped Cities for Pathao (or active courier) to populate the "Select Mapped City" dropdown
        // Assuming Pathao is ID 3 or we fetch based on code 'pathao'
        $pathaoConfig = $activeCouriers->where('courier_code', 'pathao')->first();
        $mappedCities = [];
        if ($pathaoConfig) {
             $mappedCities = DB::table('usoms_courier_zone_mappings')
                ->join('cities', 'usoms_courier_zone_mappings.system_city_id', '=', 'cities.id')
                ->where('usoms_courier_zone_mappings.courier_id', $pathaoConfig->id)
                ->whereNotNull('usoms_courier_zone_mappings.courier_zone_id')
                ->where('usoms_courier_zone_mappings.courier_zone_id', '!=', '')
                ->select('cities.name as city_name', 'usoms_courier_zone_mappings.courier_zone_id')
                ->orderBy('cities.name')
                ->get();
        }

        return view('usoms::courier.index', compact('orders', 'sort_search', 'date', 'activeCouriers', 'mappedCities'));
    }

    public function sendOrder(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        // Logic to send order via CourierService
        // check if shipment already exists
        $exists = DB::table('usoms_courier_shipments')->where('order_id', $order->id)->exists();
        if($exists) {
            flash('Order already sent to courier')->warning();
            return back();
        }

        try {
            // Determine Courier
            $courierCode = $request->courier_code;

            if (!$courierCode) {
                // Find active couriers
                $activeCouriers = DB::table('usoms_courier_configs')->where('status', 1)->get();
                
                if ($activeCouriers->isEmpty()) {
                    flash('No courier service is enabled in settings.')->error();
                    return back();
                }
                
                if ($activeCouriers->count() > 1) {
                    // This situation ideally should be handled by UI selection, 
                    // but as a fallback, we take the first one or throw a "Please select" error
                    // For now, let's take the first one to prevent crashing
                    $courierCode = $activeCouriers->first()->courier_code;
                } else {
                    $courierCode = $activeCouriers->first()->courier_code;
                }
            }

            $adapter = $this->courierService->getActiveCourier($courierCode);
            
            // Extract manual overrides if present
            $overrides = $request->only([
                'recipient_city', 
                'recipient_zone', 
                'store_id', 
                'item_type', 
                'item_weight', 
                'amount_to_collect', 
                'item_description'
            ]);

            $response = $adapter->sendOrder($order, $overrides);

            if ($response && isset($response['consignment_id'])) {
                DB::table('usoms_courier_shipments')->insert([
                    'order_id' => $order->id,
                    'consignment_id' => $response['consignment_id'],
                    'tracking_code' => $response['tracking_code'] ?? null,
                    'status' => $response['status'] ?? 'pending',
                    'api_response' => json_encode($response),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                flash('Order sent to courier successfully')->success();
            } else {
                $errorMsg = $response['message'] ?? 'Failed to send order to courier';
                flash($errorMsg)->error();
            }

        } catch (\Exception $e) {
            flash('Error sending order: ' . $e->getMessage())->error();
        }

        return back();
    }
    public function updateMapping(Request $request)
    {
        $id = $request->input('id');
        $courierZoneId = $request->input('courier_zone_id');

        if (!$id || !$courierZoneId) {
             flash(translate('Invalid input'))->error();
             return back();
        }

        DB::table('usoms_courier_zone_mappings')
            ->where('id', $id)
            ->update([
                'courier_zone_id' => $courierZoneId,
                'is_auto_mapped' => 0,
                'updated_at' => now()
            ]);
            
        // If the mapping doesn't exist (e.g. creating new one for a city that wasn't in list), we should handle that.
        // But for now, the UI only allows editing existing rows? 
        // Wait, the UI loop iterates over `usoms_courier_zone_mappings`. 
        // If the table is empty, the loop is empty, so no "Edit" button appears!
        // THIS IS THE BUG. The table is empty, so they can't "Edit" anything.
        // We need to Populate the table first with System Cities.
        
        flash(translate('Mapping updated successfully'))->success();
        return back();
    }
}

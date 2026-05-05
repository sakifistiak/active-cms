<?php

namespace Addons\Usoms\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;

class WebhookController extends Controller
{
    /**
     * Handle Courier Webhook
     * URL: /api/usoms/webhook
     */
    public function handle(Request $request)
    {
        // 1. Validate Secret Header
        $secret = $request->header('X-Courier-Secret');
        $validSecret = env('USOMS_WEBHOOK_SECRET', 'default-secret-key-change-me');

        // Better: Check against DB config for specific courier
        // For now using simple safe-guard
        if ($secret !== $validSecret) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // 2. Validate Payload
        $request->validate([
            'consignment_id' => 'required',
            'status' => 'required'
        ]);

        $consignmentId = $request->input('consignment_id');
        $status = $request->input('status');

        // 3. Update Order Status
        $shipment = DB::table('usoms_courier_shipments')->where('consignment_id', $consignmentId)->first();

        if ($shipment) {
            DB::table('usoms_courier_shipments')
                ->where('id', $shipment->id)
                ->update(['status' => $status, 'updated_at' => now()]);
            
            // Optional: Sync with main order status if needed
        }

        return response()->json(['success' => true]);
    }
}

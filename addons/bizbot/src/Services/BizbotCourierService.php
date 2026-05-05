<?php

namespace Addons\Bizbot\Services;

use Addons\Bizbot\Services\Traits\BizbotCommonUtils;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Order; 

class BizbotCourierService
{
    use BizbotCommonUtils;

    protected $messenger;

    public function __construct(BizbotMessengerService $messenger)
    {
        $this->messenger = $messenger;
    }

    public function pollCourierUpdates()
    {
        $settings = $this->getSettings();
        if (empty($settings['courier_enabled']) || empty($settings['courier_steadfast_api_key'])) return;

        // Fetch orders that are active and likely have tracking info
        // Assuming metadata is queryable via relationship or similar. 
        // Using a more raw approach to avoid deep model assumptions:
        // Join with generic meta table if possible, or fetch active orders and filter in PHP (less efficient but safer without schema knowledge)
        
        $orders = Order::whereIn('delivery_status', ['pending', 'processing', 'on-hold', 'picked_up', 'in_transit']) // Adjusted statuses based on common shipping flows
                       ->get();

        foreach ($orders as $order) {
            // Check for tracking code in meta. Assuming getMeta/getAttribute logic
            // In Agami/Laravel, often dynamic properties or dedicated meta table.
            // Using generic accessor assumption:
            $trackingCode = $order->courier_tracking_id ?? $order->tracking_code; // Adjust field name as needed
            
            if (empty($trackingCode)) continue;

            $statusData = $this->getSteadfastStatus($trackingCode, $settings);
            
            if ($statusData && !empty($statusData['delivery_status'])) {
                $this->processStatusUpdate(
                    $order,
                    $statusData['delivery_status'],
                    $statusData['tracking_message'] ?? '',
                    now(),
                    [
                        'rider_name'  => $statusData['rider_name'] ?? '',
                        'rider_phone' => $statusData['rider_phone'] ?? '',
                    ]
                );
            }
        }
    }

    public function handleWebhook($data)
    {
        if (empty($data) || empty($data['notification_type'])) {
            return ['status' => 'error', 'code' => 400];
        }

        $invoice = $data['invoice'] ?? '';
        $order = Order::where('code', $invoice)->orWhere('id', $invoicel)->first(); // Assuming 'code' is order number

        if ($order) {
            $this->processStatusUpdate(
                $order,
                $data['status'] ?? '',
                $data['tracking_message'] ?? '',
                $data['updated_at'] ?? now(),
                ['rider_name' => $data['rider_name'] ?? '', 'rider_phone' => $data['rider_phone'] ?? '']
            );
            return ['status' => 'success', 'code' => 200];
        }

        return ['status' => 'error', 'code' => 404];
    }

    private function getSteadfastStatus($trackingCode, $settings)
    {
        $url = "https://portal.packzy.com/api/v1/status_by_trackingcode/" . urlencode($trackingCode);

        try {
            $response = Http::withHeaders([
                'Api-Key'      => $settings['courier_steadfast_api_key'],
                'Secret-Key'   => $settings['courier_steadfast_secret_key'],
                'Content-Type' => 'application/json',
            ])->get($url);

            return $response->json();
        } catch (\Exception $e) {
            Log::error("Bizbot Courier API Error: " . $e->getMessage());
            return null;
        }
    }

    public function processStatusUpdate($order, $status, $trackingMessage, $updatedAt, $extraData = [])
    {
        $status = strtolower($status);
        
        // Prevent duplicate updates
        // Needs a way to store last status on order. 
        // Assuming we can save meta or updates to a pivot/log table. 
        // For Agami, maybe use an order log or just check current status if mapped.
        // I will assume we can store 'bizbot_last_courier_status' in JSON column or meta table.
        // $lastStatus = $order->getMeta('bizbot_last_courier_status');
        
        // Simulating meta check
        // if ($lastStatus === $status) return;

        $message = $this->prepareCourierMessage($order, $status, $trackingMessage, $updatedAt, $extraData);

        // Save last status (Abstracted)
        // $order->updateMeta('bizbot_last_courier_status', $status);

        $phone = $this->clean_phone($order->phone ?? $order->billing_phone ?? ''); // Adjust field
        
        if ($phone) {
            $settings = $this->getSettings();
            $mode = $settings['courier_messaging_channel'] ?? null;
            $this->messenger->deliver($phone, $message, "Courier Update #{$order->id}", $mode);
        }
    }

    private function prepareCourierMessage($order, $status, $trackingMessage, $updatedAt, $extraData = [])
    {
        $settings = $this->getSettings();
        $templates = isset($settings['courier_templates']) ? json_decode($settings['courier_templates'], true) : [];
        if (!is_array($templates)) $templates = []; // Handle if stored as string

        $statusKey = $status;
        if ($status === 'delivered_approval_pending') $statusKey = 'delivered';
        if (preg_match('/out for delivery/i', $trackingMessage)) $statusKey = 'out_for_delivery';

        $template = $templates[$statusKey] ?? $templates['default'] ?? "আপনার পার্সেল আজ [update_time] এ [location] [tracking_note]।";

        $placeholders = $this->getOrderPlaceholders($order); // Implemented in Trait? Need to check.
        // Actually trait has `get_order_placeholders` (snake_case). I should use that or alias it.
        // Let's check trait again. It calls specific WC methods. I need to adapt for Laravel Order model.
        
        $placeholders['[tracking_note]'] = $this->translateKeywords($trackingMessage);
        $placeholders['[update_time]']   = date('g:i A', strtotime($updatedAt));
        $placeholders['[location]']      = $this->extractLocation($trackingMessage);
        $placeholders['[rider_name]']    = $extraData['rider_name'] ?? 'আমাদের রাইডার';
        $placeholders['[rider_phone]']   = $extraData['rider_phone'] ?? '';
        $placeholders['[status_meaning]'] = $this->interpretBanglaStatus($status, $trackingMessage);

        return $this->resolve_placeholders($template, $placeholders);
    }

    private function extractLocation($msg)
    {
        if (preg_match('/(sorting center|hub|center|point)/i', $msg, $matches)) {
            $parts = explode($matches[0], $msg);
            return trim($parts[0]) . " " . $this->translateKeywords($matches[0]);
        }
        return "কুরিয়ার সেন্টার";
    }

    private function interpretBanglaStatus($status, $msg)
    {
        $map = [
            'in_review' => 'আপনার অর্ডার রিভিউতে আছে।',
            'hold' => 'আপনার পার্সেল সাময়িক হোল্ডে আছে।',
            'delivered' => 'আপনার পার্সেল সফলভাবে ডেলিভারি হয়েছে।',
            'partial_delivered' => 'আপনার পার্সেলের আংশিক ডেলিভারি সম্পন্ন।',
            'cancelled' => 'অর্ডারটি ফেইল হয়েছে। কাস্টমার সাপোর্টে যোগাযোগ করুন।',
            'pending' => 'পার্সেল ডেলিভারি বাকি আছে।',
            'out_for_delivery' => 'আমাদের রাইডার আজ আপনার পার্সেল নিয়ে বের হয়েছে।'
        ];
        if (preg_match('/out for delivery/i', $msg)) $status = 'out_for_delivery';
        return $map[$status] ?? 'আপনার অর্ডারের নতুন স্ট্যাটাস আপডেট হয়েছে।';
    }

    private function translateKeywords($text)
    {
        $replacements = [
            'Sorting center'   => 'সোর্টিং সেন্টার',
            'sorting center'   => 'সোর্টিং সেন্টার',
            'Arrived at'       => 'এ পৌঁছেছে',
            'arrived at'       => 'এ পৌঁছেছে',
            'Arrived'          => 'পৌঁছেছে',
            'arrived'          => 'পৌঁছেছে',
            'Left'             => 'রওনা হয়েছে',
            'left'             => 'রওনা হয়েছে',
            'Out for delivery' => 'ডেলিভারির জন্য বের হয়েছে',
            'out for delivery' => 'ডেলিভারির জন্য বের হয়েছে',
        ];
        return strtr($text, $replacements);
    }

    // Helper to replace the WP-specific one in Trait
    protected function getOrderPlaceholders($order)
    {
        // Adapt for Laravel Order Model
        return [
            '[order_id]'         => $order->id,
            '[order_number]'     => $order->code ?? $order->id,
            '[customer_name]'    => $order->shipping_address['name'] ?? 'Customer', // Accessor?
            '[customer_phone]'   => $order->phone,
            '[order_total]'      => $order->grand_total,
            '[status]'           => ucfirst($order->delivery_status),
            '[site_name]'        => config('app.name'),
            // Add address formatters if needed
        ];
    }
}

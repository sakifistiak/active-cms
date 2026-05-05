<?php

namespace Addons\Bizbot\Listeners;

use Addons\Bizbot\Services\BizbotMessengerService;
use Addons\Bizbot\Services\Traits\BizbotCommonUtils;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Order;

class BizbotOrderListener
{
    use BizbotCommonUtils;

    protected $messenger;

    public function __construct(BizbotMessengerService $messenger)
    {
        $this->messenger = $messenger;
    }

    // Handled by Event::listen in ServiceProvider for OrderUpdated event class
    // Keeping for backward compatibility if needed, but ServiceProvider now calls handleOrderUpdated directly for Model Event
    public function handle($event)
    {
        $order = $event->order ?? $event;
        if ($order instanceof Order) {
            $this->handleOrderUpdated($order);
        }
    }

    // Merged logic: Handle both "Placed" (grand_total completion) and "Status Change"
    public function handleOrderUpdated(Order $order)
    {
        // Enforce License Check
        $licenseService = app(\Addons\Bizbot\Services\BizbotLicenseService::class);
        if (!$licenseService->isValid()) {
             Log::warning("Bizbot License Invalid. Skipping Order {$order->code} notifications.");
             return;
        }

        // 1. Check for Order Placement (grand_total changed from 0 to X, and order is recent)
        // OrderController saves order first (total=0), then adds details, then saves again (total=X).
        if ($order->wasChanged('grand_total')) {
            $originalTotal = $order->getOriginal('grand_total');
            // If original was 0 or null, and it's a very fresh order (created in last 5 mins), treat as "Placed"
            if (($originalTotal == 0 || $originalTotal === null) && $order->created_at->diffInMinutes(now()) < 10) {
                 // Force reload from DB to ensure we get the final persisted amount
                 $freshOrder = $order->fresh();
                 
                 // Explicit check to strictly avoid sending 0 amount notifications
                 if ($freshOrder && $freshOrder->grand_total > 0) {
                     Log::info("Bizbot: Detected Order Placement for Order {$order->code}. Amount: {$freshOrder->grand_total}");
                     $this->sendOrderPlacedNotification($freshOrder);
                 } else {
                     Log::info("Bizbot: Skipped Order Placement for Order {$order->code} because amount is 0.");
                 }
            }
        }

        // 2. Check for Status Change
        if ($order->wasChanged('delivery_status')) {
             Log::info("Bizbot: Detected Status Change for Order {$order->code} to {$order->delivery_status}");
             $this->processStatusChange($order);
        }
    }

    protected function sendOrderPlacedNotification(Order $order) 
    {
        try {
            $settings = DB::table('bizbot_settings')->pluck('value', 'key')->toArray();

            // Customer Notification
            if (!empty($settings['customer_notification_enabled'])) {
                $msg = $settings['customer_order_msg'] ?? 'Order [order_code] placed successfully.';
                $this->sendMessage($order, $msg, 'Order Placed (Customer)', false);
            }

            // Admin Notification
            if (!empty($settings['admin_notification_enabled'])) {
                $adminPhone = $settings['admin_phone'] ?? null;
                if ($adminPhone) {
                    $msg = $settings['admin_order_msg'] ?? 'New order [order_code] from [name]. Amount: [amount]';
                    $this->sendMessage($order, $msg, 'Order Placed (Admin)', true, $adminPhone);
                }
            }
        } catch (\Exception $e) {
            Log::error("BizBot Order Placed Error: " . $e->getMessage());
        }
    }

    protected function processStatusChange(Order $order)
    {
        try {
            $settings = DB::table('bizbot_settings')->pluck('value', 'key')->toArray();
            $status = $order->delivery_status;
            $key = 'status_msg_enabled_' . $status;

            if (!empty($settings[$key])) {
                $template = $settings['status_msg_' . $status] ?? 'Your order status is: [status]';
                $this->sendMessage($order, $template, 'Order Status Change (' . $status . ')', false);
            }
        } catch (\Exception $e) {
            Log::error("BizBot Order Updated Error: " . $e->getMessage());
        }
    }

    protected function sendMessage($order, $template, $logContext, $isAdmin = false, $overridePhone = null)
    {
        $msg = $this->replacePlaceholders($template, $order);
        
        $phone = $overridePhone;
        if (!$phone) {
             $phone = $order->user ? $order->user->phone : null;
             // Fallback to shipping address
             if (!$phone && !empty($order->shipping_address)) {
                 $shipping = is_string($order->shipping_address) ? json_decode($order->shipping_address) : $order->shipping_address;
                 if (is_object($shipping)) $phone = $shipping->phone ?? null;
                 elseif (is_array($shipping)) $phone = $shipping['phone'] ?? null;
             }
        }

        if ($phone) {
            $cleanPhone = $this->sanitizePhone($phone);
            if ($cleanPhone) {
                // Log final phone being sent to for debugging
                Log::info("Bizbot: Sending '$logContext' to $cleanPhone");
                $this->messenger->deliver($cleanPhone, $msg, $logContext);
            } else {
                Log::warning("Bizbot: Invalid phone number '$phone' for '$logContext' after sanitization.");
            }
        } else {
            Log::warning("Bizbot: No phone number found for '$logContext' on Order {$order->code}.");
        }
    }

    protected function replacePlaceholders($template, $order)
    {
        $items = $order->orderDetails->map(function($detail){
            return $detail->product->name . ' x ' . $detail->quantity;
        })->implode(', ');

        $phone = $order->user ? $order->user->phone : '';
        // Sanitize phone for placeholder display
        $phone = $this->sanitizePhone($phone);
        
        $status = $order->delivery_status ?? '';

        return str_replace(
            ['[name]', '[order_code]', '[amount]', '[items]', '[status]', '[phone]'],
            [
                $order->user ? $order->user->name : 'Customer',
                $order->code,
                strip_tags(single_price($order->grand_total)),
                $items,
                ucfirst(str_replace('_', ' ', $status)),
                $phone
            ],
            $template
        );
    }

    protected function sanitizePhone($phone)
    {
        if (empty($phone)) return null;

        // 1. Remove all non-numeric characters first (including +)
        // Wait, if we have +880, stripping + leaves 880. If we have +BD, stripping + and char leaves DB?
        // Let's strip spaces and dashes first.
        $phone = str_replace([' ', '-', '(', ')'], '', $phone);

        // 2. Handle specific prefixes
        if (strpos($phone, '+BD0') === 0) {
             $phone = str_replace('+BD0', '880', $phone);
        } elseif (strpos($phone, '+BD') === 0) {
             $phone = str_replace('+BD', '880', $phone);
        } elseif (strpos($phone, 'BD0') === 0) {
             $phone = str_replace('BD0', '880', $phone);
        } elseif (strpos($phone, 'BD') === 0) {
             $phone = str_replace('BD', '880', $phone);
        }

        // 3. Just in case user put +880 -> 880 (after stripping + if we use regex)
        // Let's just strip leading '+'
        $phone = ltrim($phone, '+');
        
        // 4. Ensure it starts with 880 for BD numbers (if it looks like one)
        // If starts with 017..., prepend 880
        if (preg_match('/^01[0-9]{9}$/', $phone)) {
            $phone = '880' . substr($phone, 1);
        }
        // If starts with 17..., prepend 880
        elseif (preg_match('/^1[0-9]{9}$/', $phone)) {
            $phone = '880' . $phone;
        }

        return $phone;
    }
}

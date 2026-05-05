<?php

namespace Addons\Usoms\Services\Courier\Adapters;

use Addons\Usoms\Services\Courier\CourierInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SteadfastAdapter implements CourierInterface
{
    protected $config;

    public function __construct()
    {
        // Load config from Database, NOT .env
        $this->config = DB::table('usoms_courier_configs')->where('courier_code', 'steadfast')->first();
        
        if (!$this->config) {
            throw new \Exception("Steadfast Courier Configuration Missing");
        }
    }

    private function getHeaders()
    {
        $creds = json_decode($this->config->api_credentials, true);
        return [
            'Api-Key' => $creds['api_key'] ?? '',
            'Secret-Key' => $creds['secret_key'] ?? '',
            'Content-Type' => 'application/json'
        ];
    }

    private function getBaseUrl()
    {
        $creds = json_decode($this->config->api_credentials, true);
        return $creds['base_url'] ?? 'https://portal.steadfast.com.bd/api/v1';
    }

    public function sendOrder($order, $overrides = [])
    {
        try {
            $shippingAddress = is_string($order->shipping_address) ? json_decode($order->shipping_address) : $order->shipping_address;

            // Handle both array/object access if unsure
            $recipientName = $shippingAddress->name ?? $shippingAddress['name'] ?? '';
            $recipientPhone = $shippingAddress->phone ?? $shippingAddress['phone'] ?? '';
            $recipientAddress = $shippingAddress->address ?? $shippingAddress['address'] ?? '';

            $response = Http::withHeaders($this->getHeaders())
                ->post($this->getBaseUrl() . '/create_order', [
                    'invoice' => $order->code,
                    'recipient_name' => $recipientName,
                    'recipient_phone' => $recipientPhone,
                    'recipient_address' => $recipientAddress,
                    'cod_amount' => $order->grand_total,
                    'note' => $order->note
                ]);

            \Illuminate\Support\Facades\Log::info('Steadfast Request Payload', [
                'recipient_name' => $recipientName,
                'recipient_phone' => $recipientPhone,
                'invoice' => $order->code
            ]);
            \Illuminate\Support\Facades\Log::info('Steadfast API Response', $response->json());

            $data = $response->json();

            if (isset($data['consignment'])) {
                return [
                    'success' => true,
                    'consignment_id' => $data['consignment']['consignment_id'],
                    'tracking_code' => $data['consignment']['tracking_code'] ?? null,
                    'status' => $data['consignment']['status'] ?? 'pending',
                    'message' => 'Order placed successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $data['message'] ?? 'Unknown Error from Steadfast'
                ];
            }

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function checkStatus($consignmentId)
    {
        // Implementation for status check
        return 'pending'; 
    }

    public function getZones()
    {
         // Implementation to fetch zones
         return [];
    }
}

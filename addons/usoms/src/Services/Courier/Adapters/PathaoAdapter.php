<?php

namespace Addons\Usoms\Services\Courier\Adapters;

use Addons\Usoms\Services\Courier\CourierInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PathaoAdapter implements CourierInterface
{
    private $config;
    private $configRow;

    public function __construct()
    {
        // Load config from Database
        $this->configRow = DB::table('usoms_courier_configs')->where('courier_code', 'pathao')->first();

        if (!$this->configRow) {
             throw new \Exception("Pathao Courier Configuration Missing");
        }
        $this->config = json_decode($this->configRow->api_credentials, true);
    }

    private function getBaseUrl()
    {
        return $this->config['base_url'] ?? 'https://courier-api-sandbox.pathao.com';
    }

    private function getHeaders()
    {
        return [
            'Authorization' => 'Bearer ' . $this->getAccessToken(),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        ];
    }

    private function getAccessToken()
    {
        // Check if we have a valid access token stored
        if (isset($this->config['access_token']) && isset($this->config['expires_at'])) {
            if (time() < $this->config['expires_at']) {
                return $this->config['access_token'];
            }
        }

        // Token missing or expired, try to refresh or login
        return $this->issueNewToken();
    }

    private function issueNewToken()
    {
        $payload = [
            'client_id' => $this->config['client_id'],
            'client_secret' => $this->config['client_secret'],
            'username' => $this->config['username'],
            'password' => $this->config['password'],
            'grant_type' => 'password'
        ];

        // If we have a refresh token, try that first (optional optimization, but strict login is safer for now)
        // Note: Doc shows refresh token flow also uses /issue-token endpoint
        
        $response = Http::post($this->getBaseUrl() . '/aladdin/api/v1/issue-token', $payload);

        if ($response->successful()) {
            $data = $response->json();
            
            // Save tokens back to DB
            $this->config['access_token'] = $data['access_token'];
            $this->config['refresh_token'] = $data['refresh_token'];
            $this->config['expires_at'] = time() + $data['expires_in'] - 60; // buffer 60s
            
            DB::table('usoms_courier_configs')
                ->where('id', $this->configRow->id)
                ->update(['api_credentials' => json_encode($this->config)]);

            return $data['access_token'];
        } else {
            Log::error('Pathao Login Failed', $response->json());
            throw new \Exception("Pathao Login Failed: " . $response->body());
        }
    }

    private function getStoreId()
    {
        if (isset($this->config['store_id'])) {
            return $this->config['store_id'];
        }

        $response = Http::withHeaders($this->getHeaders())->get($this->getBaseUrl() . '/aladdin/api/v1/stores');
        
        if ($response->successful()) {
            $data = $response->json();
            if (!empty($data['data']['data'])) {
                $store = $data['data']['data'][0];
                $this->config['store_id'] = $store['store_id'];
                
                // Save to DB
                DB::table('usoms_courier_configs')
                    ->where('id', $this->configRow->id)
                    ->update(['api_credentials' => json_encode($this->config)]);
                    
                return $store['store_id'];
            }
        }
        
        throw new \Exception("No Store found in Pathao Account. Please create a store via the Pathao Portal or API first.");
    }

    public function sendOrder($order, $overrides = [])
    {
        try {
            // Get Access Token
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return ['success' => false, 'message' => 'Failed to get Access Token'];
            }

            // Get Config
            $creds = json_decode($this->configRow->api_credentials, true);
            
            // Allow store_id override
            $storeId = $overrides['store_id'] ?? $creds['store_id'] ?? null;

            if (!$storeId) {
                // Try fetching stores if not set (Auto-fetch logic previously added?) 
                // We keep it simple for now as per previous code
                return ['success' => false, 'message' => 'Store ID not configured'];
            }

            $shippingAddress = is_string($order->shipping_address) ? json_decode($order->shipping_address) : $order->shipping_address;

            // Mapping Fields
            $payload = [
                'store_id' => (int)$storeId, 
                'merchant_order_id' => $order->code,
                'recipient_name' => $shippingAddress->name ?? '',
                'recipient_phone' => $this->formatPhoneNumber($shippingAddress->phone ?? ''),
                'recipient_address' => $shippingAddress->address ?? '',
                'delivery_type' => 48, // 48 Normal.
                'item_type' => (int)($overrides['item_type'] ?? 2), // 2 for Parcel
                'special_instruction' => $overrides['item_description'] ?? $order->note ?? '',
                'item_quantity' => 1, 
                'item_weight' => (float)($overrides['item_weight'] ?? 0.5),
                'amount_to_collect' => (int)($overrides['amount_to_collect'] ?? $order->grand_total),
                'item_description' => $overrides['item_description'] ?? ('Order ' . $order->code)
            ];

            // Handle City/Zone Logic
            if (!empty($overrides['recipient_city']) && !empty($overrides['recipient_zone'])) {
                // MANUAL OVERRIDE
                $payload['recipient_city'] = (int)$overrides['recipient_city'];
                $payload['recipient_zone'] = (int)$overrides['recipient_zone'];
                Log::info("Pathao: Using Manual City/Zone IDs: {$payload['recipient_city']}:{$payload['recipient_zone']}");
            } else {
                // AUTO DETECTION (Fallback)
                
                // Add City/Zone if mapped
                // Try to separate city from address if city field is missing
                $cityName = $shippingAddress->city ?? $shippingAddress->city_name ?? null; 
                
                $mapping = $this->getMappedCityZone(
                    $shippingAddress->city_id ?? 0, 
                    $shippingAddress->zone_id ?? 0, 
                    $cityName,
                    $payload['recipient_address'] // Pass full address for fallback search
                );
                
                if ($mapping) {
                    $payload['recipient_city'] = (int)$mapping['city_id'];
                    $payload['recipient_zone'] = (int)$mapping['zone_id'];
                } else {
                     Log::warning("Pathao Mapping Missing for Order {$order->code}", ['city_id' => $shippingAddress->city_id ?? 0]);
                }
            }
            
            // Allow overriding defaults via config if needed, or sophisticated mapping
            if(isset($this->config['delivery_type'])) $payload['delivery_type'] = $this->config['delivery_type'];

            Log::info('Pathao Create Order Payload', $payload);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ])->post($this->getBaseUrl() . '/aladdin/api/v1/orders', $payload);

            $data = $response->json();
            
            Log::info('Pathao Create Order Response', $data);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'consignment_id' => $data['data']['consignment_id'],
                    'tracking_code' => $data['data']['consignment_id'], // Pathao uses consignment_id as tracking often
                    'status' => 'pending',
                    'message' => 'Order placed successfully to Pathao'
                ];
            } else {
                 return [
                    'success' => false,
                    'message' => isset($data['message']) ? $data['message'] . (isset($data['errors']) ? ': ' . json_encode($data['errors']) : '') : 'Unknown Error from Pathao'
                ];
            }

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    private function formatPhoneNumber($phone)
    {
        // Remove non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If it starts with 880, remove it
        if (substr($phone, 0, 3) == '880') {
            $phone = substr($phone, 3);
        }
        // If it starts with 88 (unlikely but possible), remove it
        elseif (substr($phone, 0, 2) == '88') {
            $phone = substr($phone, 2);
        }

        // Ensure it starts with 0
        if (substr($phone, 0, 1) != '0') {
            $phone = '0' . $phone;
        }

        // Limit to 11 digits
        return substr($phone, 0, 11);
    }

    private function getMappedCityZone($systemCityId, $systemZoneId, $cityName = null, $fullAddress = null)
    {
        $mapping = null;

        if ($systemCityId > 0) {
             $mapping = DB::table('usoms_courier_zone_mappings')
                ->where('courier_id', $this->configRow->id)
                ->where('system_city_id', $systemCityId)
                ->first();
        }

        // Fallback 1: Try to fuzzy match by City Name if provided
        if (!$mapping && $cityName) {
             $city = DB::table('cities')->where('name', 'like', trim($cityName))->first();
             if ($city) {
                 $mapping = DB::table('usoms_courier_zone_mappings')
                    ->where('courier_id', $this->configRow->id)
                    ->where('system_city_id', $city->id)
                    ->first();
             }
        }

        // Fallback 2: Try to find any city name inside the full address string
        if (!$mapping && $fullAddress) {
            // Get all cities
            $allCities = DB::table('cities')->pluck('id', 'name')->toArray(); 
            
            Log::info("PathaoAdapter: Searching for city in address: '$fullAddress'");

            foreach ($allCities as $name => $id) {
                if (stripos($fullAddress, $name) !== false) {
                    Log::info("PathaoAdapter: Found city '$name' (ID: $id) in address.");
                    
                    $mapping = DB::table('usoms_courier_zone_mappings')
                        ->where('courier_id', $this->configRow->id)
                        ->where('system_city_id', $id)
                        ->first();
                    
                    if ($mapping) {
                        Log::info("PathaoAdapter: Mapping found for City ID $id. Content: " . json_encode($mapping));
                        break; // Found a match
                    } else {
                        Log::info("PathaoAdapter: No mapping found for City ID $id in database.");
                    }
                }
            }
        }

        if ($mapping) {
            // We expect the courier_zone_id to be stored as "city_id:zone_id" for Pathao
            $parts = explode(':', $mapping->courier_zone_id);
            if (count($parts) == 2) {
                return [
                    'city_id' => $parts[0], 
                    'zone_id' => $parts[1]
                ];
            } else {
                Log::warning("PathaoAdapter: Invalid mapping format: " . $mapping->courier_zone_id);
            }
        }

        return null; // Mapping not found or invalid format
    }

    public function checkStatus($consignmentId)
    {
         // TODO: Implement GET /aladdin/api/v1/orders/{consignment_id}/info
         return 'pending';
    }

    public function getZones()
    {
        try {
            // Get Cities
            // Pathao API usually uses POST for city list
            $response = Http::withHeaders($this->getHeaders())
                ->post($this->getBaseUrl() . '/aladdin/api/v1/city-list', [
                    'country_id' => 1 // Bangladesh
                ]);

            if ($response->successful()) {
                $citiesData = $response->json();
                $cities = $citiesData['data']['data'] ?? [];
                
                $formattedZones = [];

                foreach ($cities as $city) {
                    $cityId = $city['city_id'];
                    $cityName = $city['city_name'];
                    
                    // Get Zones for this City
                    $zoneResponse = Http::withHeaders($this->getHeaders())
                        ->post($this->getBaseUrl() . '/aladdin/api/v1/api/v1/zone-list', [
                            'city_id' => $cityId
                        ]);
                        
                    // Note: endpoint might be /aladdin/api/v1/zone-list or similar. 
                    // Let's try standard structure. 
                    // Documentation often varies. 
                    // Safe bet: /aladdin/api/v1/cities/{city_id}/zone-list 
                    // OR POST /aladdin/api/v1/zone-list {city_id}
                    
                    // Retrying with likely endpoint for zones if the above looks weird
                    if(!$zoneResponse->successful()){
                         $zoneResponse = Http::withHeaders($this->getHeaders())
                            ->post($this->getBaseUrl() . '/aladdin/api/v1/zone-list', [
                                'city_id' => $cityId
                            ]);
                    }

                    if ($zoneResponse->successful()) {
                        $zonesData = $zoneResponse->json();
                        $zones = $zonesData['data']['data'] ?? [];
                        
                        foreach ($zones as $zone) {
                            // Format: "CityName - ZoneName (CityID:ZoneID)"
                            // We need to store matching data.
                            // The key is usually the "courier_zone_id" we save in DB.
                            // We return array suitable for "Auto Match" logic or dropdown.
                            
                            $formattedZones[] = [
                                'name' => $cityName . ' - ' . $zone['zone_name'],
                                'code' => $cityId . ':' . $zone['zone_id'], // This is what we save in mapping
                                'city_name' => $cityName,
                                'zone_name' => $zone['zone_name']
                            ];
                        }
                    }
                }
                
                return $formattedZones;
            }
        } catch (\Exception $e) {
            Log::error('Pathao getZones Exception: ' . $e->getMessage());
        }

        return [];
    }
}

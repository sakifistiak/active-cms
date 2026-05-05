<?php

namespace Addons\Usoms\Services\Courier;

use Addons\Usoms\Services\Courier\Adapters\SteadfastAdapter;
use Illuminate\Support\Facades\DB;

class CourierService
{
    /**
     * Get the active courier adapter
     */
    public function getActiveCourier($courierCode)
    {
        // Simple factory logic. In production, could be more dynamic.
        switch ($courierCode) {
            case 'steadfast':
                return new SteadfastAdapter();
            case 'pathao':
                return new \Addons\Usoms\Services\Courier\Adapters\PathaoAdapter();
            default:
                throw new \Exception("Courier adapter not found for: $courierCode");
        }
    }

    /**
     * Auto-Match System Cities to Courier Zones
     * Logic: Fuzzy match name, 80% similarity threshold
     */
    public function autoMatchZones($courierId)
    {
        // Get all system cities
        $systemCities = DB::table('cities')->get(); // Assuming 'cities' table exists in core

        // Get Courier Zones (Mocked for now, usually fetched via API)
        $courierZones = [
            ['id' => '101', 'name' => 'Dhaka City'],
            ['id' => '102', 'name' => 'Chittagong'],
            // ...
        ];

        $matchedCount = 0;

        foreach ($systemCities as $city) {
            foreach ($courierZones as $zone) {
                // Check if already mapped
                $exists = DB::table('usoms_courier_zone_mappings')
                    ->where('courier_id', $courierId)
                    ->where('system_city_id', $city->id)
                    ->exists();

                if ($exists) continue;

                // Simple string matching
                similar_text(strtolower($city->name), strtolower($zone['name']), $percent);

                if ($percent > 80) {
                    DB::table('usoms_courier_zone_mappings')->insert([
                        'courier_id' => $courierId,
                        'system_city_id' => $city->id,
                        'courier_zone_id' => $zone['id'],
                        'is_auto_mapped' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $matchedCount++;
                }
            }
        }

        return $matchedCount;
    }
}

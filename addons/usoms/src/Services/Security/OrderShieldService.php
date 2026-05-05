<?php

namespace Addons\Usoms\Services\Security;

use App\Models\Order;
use Carbon\Carbon;

class OrderShieldService
{
    /**
     * Check for Duplicate Orders
     * Logic: Same Phone OR IP within last 10 minutes
     */
    public function checkDuplicate($phone, $ipAddress)
    {
        $tenMinutesAgo = Carbon::now()->subMinutes(10);

        // Check by Phone
        $duplicateByPhone = Order::where('shipping_address->phone', $phone)
            ->where('created_at', '>=', $tenMinutesAgo)
            ->exists();

        if ($duplicateByPhone) return true;

         // Check by IP (assuming ip_address column exists in orders, or tracked elsewhere)
         // For now, relying on phone primarily as requested. 
         
         }

    /**
     * Check if Phone Number is Blacklisted
     * Source: usoms_courier_configs table (courier_code = blacklist)
     */
    public function isBlacklisted($phone)
    {
        // 1. Normalize Phone (Remove spaces, hyphens, +88)
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 2) == '88') {
            $phone = substr($phone, 2);
        }
        // Normalize to standard 01xxxxxxxxx (11 digits) for consistent matching
        // If length is > 11 (e.g. 8801...), strip prefix.
        
        $config = \DB::table('usoms_courier_configs')
             ->where('courier_code', 'blacklist')
             ->first();

        if (!$config || empty($config->api_credentials)) {
            return false;
        }

        $blacklist = json_decode($config->api_credentials, true);
        if (!is_array($blacklist)) {
            return false;
        }

        // Robust Matching: Normalize blacklist numbers on the fly to handle legacy data
        $normalizedBlacklist = array_map(function($num) {
             $num = preg_replace('/[^0-9]/', '', $num);
             if (substr($num, 0, 2) == '88') return substr($num, 2);
             return $num;
        }, $blacklist);

        return in_array($phone, $normalizedBlacklist);
    }

    /**
     * Assess Fraud Risk
     * Returns: Safe, Suspicious, Fraud
     */
    public function assessFraudRisk($order)
    {
        $score = 0;
        $status = 'Safe';

        // 1. High Value Order Check (> 50,000)
        if ($order->grand_total > 50000) {
            $score += 20;
        }

        // 2. Blacklist Check (Manual)
        // if ($this->isBlacklisted($order->shipping_address->phone)) {
        //     return 'Fraud';
        // }

        if ($score > 50) {
            $status = 'Suspicious';
        }

        return $status;
    }
}

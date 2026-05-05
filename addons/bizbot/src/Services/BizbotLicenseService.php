<?php

namespace Addons\Bizbot\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class BizbotLicenseService
{
    private $apiUrl = 'https://license.ecare.com.bd';
    private $appKey = 'base64:hJ+juOqsgG7xdNPacmYQzTK+XgIsmwo/SjAL4gFSgsc=';
    private $cacheKey = 'bizbot_license_check'; // Transient equivalent
    
    /**
     * Validate license with server
     */
    public function validate($licenseKey)
    {
        $domain = $this->getCleanDomain();

        try {
            $response = Http::timeout(15)->post($this->apiUrl . '/api/license/validate', [
                'license_key'     => $licenseKey,
                'product_slug'    => 'bizbot',
                'domain'          => $domain,
                'current_version' => $this->getCurrentVersion(),
            ]);

            if ($response->failed()) {
                return [
                    'status'  => 'error',
                    'message' => 'Connection failed: ' . $response->body()
                ];
            }

            $data = $response->json();

            if (!$data || !isset($data['status'])) {
                return [
                    'status'  => 'error',
                    'message' => 'Invalid server response'
                ];
            }

            // Verify HMAC signature
            if (!$this->verifySignature($data, $domain)) {
                // REPORT FRAUD
                $this->reportFraud('signature_tamper', [
                    'received_signature' => $data['signature'] ?? 'none',
                    'response_status' => $data['status'] ?? 'unknown',
                    'license_key' => $licenseKey
                ]);

                return [
                    'status'  => 'blocked',
                    'message' => 'Invalid server signature - response may be tampered'
                ];
            }

            // Store license data
            $data['license_key'] = $licenseKey;
            $data['last_check'] = now();
            
            $this->storeLicenseData($data);

            // Clear cache to force fresh UI state
            Cache::forget($this->cacheKey);

            return $data;

        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Verify HMAC signature from server
     */
    private function verifySignature($data, $domain)
    {
        if (!isset($data['signature'])) {
            return false;
        }

        $expiry = $data['expiry_date'] ?? '';
        $expectedSig = hash_hmac('sha256', $domain . $expiry, $this->appKey);

        return hash_equals($expectedSig, $data['signature']);
    }

    /**
     * Get clean domain without protocol
     */
    private function getCleanDomain()
    {
        $domain = request()->getHost(); 
        // fallback if running from console where request host might be localhost
        if ($domain == 'localhost' && config('app.url')) {
             $parsed = parse_url(config('app.url'));
             if (isset($parsed['host'])) $domain = $parsed['host'];
        }
        
        $domain = str_replace(['http://', 'https://', 'www.'], '', $domain);
        return rtrim($domain, '/');
    }

    /**
     * Check if license is valid
     */
    public function isValid()
    {
        $data = $this->getLicenseData();

        if (!$data || !isset($data['status'])) {
            return false;
        }

        return $data['status'] === 'valid';
    }

    /**
     * Check if license is expired
     */
    public function isExpired()
    {
        $data = $this->getLicenseData();

        if (!$data) {
            return true;
        }

        if (isset($data['expiry_date']) && $data['expiry_date']) {
            return strtotime($data['expiry_date']) < time();
        }

        return $data['status'] !== 'valid';
    }

    /**
     * Get stored license data from DB
     */
    public function getLicenseData()
    {
        $row = DB::table('bizbot_settings')->where('key', 'license_data')->first();
        return $row ? json_decode($row->value, true) : null;
    }

    private function storeLicenseData($data)
    {
        DB::table('bizbot_settings')->updateOrInsert(
            ['key' => 'license_data'],
            ['value' => json_encode($data)]
        );
    }
    
    public function getLicenseKey()
    {
        $data = $this->getLicenseData();
        return $data['license_key'] ?? '';
    }

    /**
     * Deactivate License (Clear local data)
     */
    public function deactivate()
    {
        DB::table('bizbot_settings')->where('key', 'license_data')->delete();
        Cache::forget($this->cacheKey);
        
        // Optional: Call server to release license if API supports it
        // For now, local deactivation is sufficient as re-activation will validate again.
        return true;
    }

    /**
     * Periodic license check
     */
    public function checkPeriodic()
    {
        $licenseKey = $this->getLicenseKey();

        if ($licenseKey) {
            $this->validate($licenseKey);
        }
    }

    /**
     * Report fraud attempt to license server
     */
    public function reportFraud($alertType, $details = [])
    {
        $licenseKey = $this->getLicenseKey();
        $domain = $this->getCleanDomain();

        try {
            Http::timeout(10)->post($this->apiUrl . '/api/report-fraud', [
                'license_key' => $licenseKey,
                'alert_type'  => $alertType,
                'domain'      => $domain,
                'details'     => $details,
            ]);
        } catch (\Exception $e) {
            // fail silently
        }
    }
    
    private function getCurrentVersion()
    {
        // Define version or read from composer/module.json if available
        // Hardcoding based on assumption or need to find where version is stored.
        return '1.0.0'; 
    }
}

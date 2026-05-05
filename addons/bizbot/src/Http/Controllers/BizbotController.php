<?php

namespace Addons\Bizbot\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Addons\Bizbot\Services\BizbotApiService;
use Addons\Bizbot\Services\BizbotSmsService;

class BizbotController extends Controller
{
    protected $licenseService;

    public function __construct(BizbotApiService $apiService, BizbotSmsService $smsService, \Addons\Bizbot\Services\BizbotLicenseService $licenseService)
    {
        $this->apiService = $apiService;
        $this->smsService = $smsService;
        $this->licenseService = $licenseService;
    }

    public function activateLicense(Request $request)
    {
        $request->validate(['license_key' => 'required']);
        $res = $this->licenseService->validate($request->license_key);

        if ($res['status'] === 'valid' || $res['status'] === 'active') {
             return redirect()->back()->with('success', 'License activated successfully.');
        } else {
             return redirect()->back()->with('error', $res['message'] ?? 'Activation failed');
        }
    }

    public function deactivateLicense()
    {
        $this->licenseService->deactivate();
        return redirect()->back()->with('success', 'License deactivated successfully.');
    }

    public function index()
    {
        $settings = DB::table('bizbot_settings')->pluck('value', 'key')->toArray();
        // Defaults
        $defaults = [
            'api_key' => '',
            'guid' => '',
            'sms_enabled' => 0,
            'sms_provider' => 'bulksmsbd',
            'messaging_mode' => 'whatsapp_only',
            'courier_enabled' => 0,
            'abandoned_cart_enabled' => 0,
        ];
        $settings = array_merge($defaults, $settings);
        
        // Add license info to view
        $licenseData = $this->licenseService->getLicenseData();
        $settings['license_status'] = $licenseData['status'] ?? 'inactive';
        $settings['license_key'] = $licenseData['license_key'] ?? '';
        $settings['license_expiry'] = $licenseData['expiry_date'] ?? '';

        return view('bizbot::settings', compact('settings'));
    }


    public function store(Request $request)
    {
        $data = $request->except(['_token']);
        
        foreach ($data as $key => $value) {
            DB::table('bizbot_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => is_array($value) ? json_encode($value) : $value]
            );
        }

        return back()->with('success', 'Settings saved successfully.');
    }

    public function testConnection(Request $request)
    {
        $phone = $request->input('phone');
        $apiKey = $request->input('api_key');
        $guid = $request->input('guid');

        $res = $this->apiService->sendMessage($phone, "Bizbot Test Message", $apiKey, $guid);
        return response()->json($res);
    }

    public function testSms(Request $request)
    {
        $phone = $request->input('phone');
        $apiKey = $request->input('api_key'); // Generic input name, resolve provider inside
        $provider = $request->input('provider', 'bulksmsbd');
        $senderId = $request->input('sender_id', '');

        $res = $this->smsService->sendMessage($phone, "Bizbot SMS Test", $apiKey, $senderId, $provider);
        return response()->json($res);
    }
    
    public function checkSmsBalance(Request $request)
    {
        $apiKey = $request->input('api_key');
        $provider = $request->input('provider', 'bulksmsbd');
        
        $res = $this->smsService->getBalance($apiKey, $provider);
        return response()->json($res);
    }
}

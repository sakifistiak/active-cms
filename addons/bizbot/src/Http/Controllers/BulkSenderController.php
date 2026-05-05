<?php

namespace Addons\Bizbot\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Addons\Bizbot\Services\BizbotMessengerService;
use App\Models\User;
use App\Models\Order; // Assuming Order model exists

class BulkSenderController extends Controller
{
    protected $messenger;

    public function __construct(BizbotMessengerService $messenger)
    {
        $this->messenger = $messenger;
    }

    public function index()
    {
        return view('bizbot::bulk_sender');
    }

    public function initSession(Request $request)
    {
        // License Check
        $licenseService = app(\Addons\Bizbot\Services\BizbotLicenseService::class);
        if (!$licenseService->isValid()) {
            return response()->json(['success' => false, 'message' => 'Bizbot License Inactive. Please activate license.']);
        }

        $filterType = $request->input('filter_type');
        $recipients = [];

        if ($filterType === 'manual') {
            $raw = $request->input('manual_numbers');
            // Basic sanitization
            $list = explode("\n", str_replace(["\r", ","], "\n", $raw));
            foreach ($list as $phone) {
                $clean = preg_replace('/\D/', '', $phone);
                if ($clean) $recipients[] = $clean;
            }
        } elseif ($filterType === 'all_customers') {
            // Fetch distinct phone numbers from Users table
            $recipients = User::where('user_type', 'customer')
                              ->whereNotNull('phone')
                              ->pluck('phone')
                              ->filter()
                              ->toArray(); 
        } elseif ($filterType === 'product_customers') {
            $productId = $request->input('product_id');
            // Fetch users who bought product
            // Complex query depending on schema.
            // Placeholder:
            $recipients = []; // Not implementing specific product query without schema knowledge
        }

        $recipients = array_values(array_unique($recipients));
        $total = count($recipients);

        if ($total === 0) {
            return response()->json(['success' => false, 'message' => 'No recipients found.']);
        }

        $sessionData = [
            'recipients' => $recipients,
            'total'      => $total,
            'processed'  => 0,
            'sent'       => 0,
            'failed'     => 0,
            'channel'    => $request->input('bulk_channel', 'whatsapp_only'),
            'message'    => $request->input('message'),
            'delay'      => intval($request->input('delay', 0)),
            'logs'       => ['Initialized session with ' . $total . ' recipients.']
        ];

        session(['bizbot_bulk_session' => $sessionData]);

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'processed' => 0,
                'sent' => 0,
                'failed' => 0,
                'is_complete' => false,
                'logs' => $sessionData['logs']
            ]
        ]);
    }

    public function processBatch(Request $request)
    {
        // License Check
        $licenseService = app(\Addons\Bizbot\Services\BizbotLicenseService::class);
        if (!$licenseService->isValid()) {
            return response()->json(['success' => false, 'message' => 'License Inactive']);
        }

        // Prevent timeout for delayed batches
        set_time_limit(0); 

        $sessionData = session('bizbot_bulk_session');
        if (!$sessionData || empty($sessionData['recipients'])) {
            return response()->json(['success' => false, 'message' => 'No active session']);
        }

        $offset = intval($request->input('offset', 0));
        $channel = $sessionData['channel'];
        $rawMessage = $sessionData['message'];
        $delay = $sessionData['delay'] ?? 0;

        // If delay is active, reduce batch size to 1 to ensure smooth UI updates and avoid timeouts
        $batchSize = ($delay > 0) ? 1 : (($channel === 'sms_only') ? 50 : 5);
        
        $batch = array_slice($sessionData['recipients'], $offset, $batchSize);

        if (empty($batch)) {
            return response()->json(['success' => true, 'data' => ['is_complete' => true]]);
        }

        $batchLogs = [];
        $sentInBatch = 0;
        $failedInBatch = 0;

        foreach ($batch as $phone) {
            // Apply delay before sending (except first item if we want, but simple sleep is fine)
            if ($delay > 0) {
                sleep($delay);
            }

            // Placeholder resolution (basic)
            $msg = str_replace('[phone]', $phone, $rawMessage); 

            $res = $this->messenger->deliver($phone, $msg, "Bulk", $channel);

            if ($res['success']) {
                $sentInBatch++;
                $batchLogs[] = "Sent to $phone";
            } else {
                $failedInBatch++;
                $batchLogs[] = "Failed to $phone: " . implode(', ', $res['errors']);
            }
        }

        $sessionData['processed'] += count($batch);
        $sessionData['sent'] += $sentInBatch;
        $sessionData['failed'] += $failedInBatch;
        
        session(['bizbot_bulk_session' => $sessionData]);

        $nextOffset = $offset + count($batch);

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $sessionData['total'],
                'sent_count' => $sessionData['sent'],
                'failed_count' => $sessionData['failed'],
                'next_offset' => $nextOffset,
                'is_complete' => $nextOffset >= $sessionData['total'],
                'logs' => $batchLogs
            ]
        ]);
    }
}

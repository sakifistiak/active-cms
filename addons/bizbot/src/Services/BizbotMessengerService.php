<?php

namespace Addons\Bizbot\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BizbotMessengerService
{
    protected $apiService;
    protected $smsService;

    public function __construct(BizbotApiService $apiService, BizbotSmsService $smsService)
    {
        $this->apiService = $apiService;
        $this->smsService = $smsService;
    }

    /**
     * Send a message to a recipient using the configured mode.
     *
     * @param string $phone Sanitized phone number.
     * @param string $message Prepared message.
     * @param string $context Context for logging.
     * @param string|null $mode Override global messaging mode.
     * @return array Results summary.
     */
    public function deliver($phone, $message, $context = 'System', $mode = null)
    {
        $settings = $this->getSettings();
        
        // Messaging Mode
        $messagingMode = $mode ?: ($settings['messaging_mode'] ?? 'whatsapp_only');
        $smsEnabled = !empty($settings['sms_enabled']);

        $results = [
            'whatsapp' => false,
            'sms' => false,
            'success' => false,
            'errors' => []
        ];

        // 1. WhatsApp Attempt
        if ($messagingMode !== 'sms_only') {
            $apiKey = $settings['api_key'] ?? '';
            $channelGuid = $settings['guid'] ?? '';

            $waRes = $this->apiService->sendMessage($phone, $message, $apiKey, $channelGuid);

            if ($waRes['ok']) {
                $results['whatsapp'] = true;
                $results['success'] = true;
                Log::info("Bizbot [$context]: WhatsApp sent to $phone");
            } else {
                $err = is_string($waRes['error']) ? $waRes['error'] : json_encode($waRes['error']);
                $results['errors'][] = "WhatsApp: $err";
                Log::error("Bizbot [$context]: WhatsApp failed for $phone: $err");
            }
        }

        // 2. SMS Logic
        $mustSendSms = false;
        if ($smsEnabled) {
            if ($messagingMode === 'sms_only') $mustSendSms = true;
            if ($messagingMode === 'whatsapp_sms_both') $mustSendSms = true;
            if ($messagingMode === 'whatsapp_sms_fallback' && !$results['whatsapp']) $mustSendSms = true;
        }

        if ($mustSendSms) {
            $smsProvider = $settings['sms_provider'] ?? 'bulksmsbd';
            $smsKey = ($smsProvider === 'greenweb') 
                ? ($settings['sms_api_key_greenweb'] ?? '') 
                : ($settings['sms_api_key_bulksmsbd'] ?? '');
            $senderId = ($smsProvider === 'bulksmsbd') 
                ? ($settings['sms_sender_id_bulksmsbd'] ?? '') 
                : '';

            if (!empty($smsKey)) {
                $smsRes = $this->smsService->sendMessage($phone, $message, $smsKey, $senderId, $smsProvider);
                if ($smsRes['ok']) {
                    $results['sms'] = true;
                    $results['success'] = true;
                    Log::info("Bizbot [$context]: SMS sent to $phone");
                } else {
                    $err = is_string($smsRes['error']) ? $smsRes['error'] : json_encode($smsRes['error']);
                    $results['errors'][] = "SMS: $err";
                    Log::error("Bizbot [$context]: SMS failed for $phone: $err");
                }
            } else {
                $results['errors'][] = "SMS: Missing Credentials";
                Log::warning("Bizbot [$context]: SMS skipped for $phone (Missing Key)");
            }
        }

        return $results;
    }

    protected function getSettings()
    {
        // Simple key-value retrieval from bizbot_settings table
        return DB::table('bizbot_settings')->pluck('value', 'key')->toArray();
    }
}

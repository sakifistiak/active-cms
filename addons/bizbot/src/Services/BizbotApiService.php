<?php

namespace Addons\Bizbot\Services;

use Addons\Bizbot\Services\Traits\BizbotCommonUtils;
use Illuminate\Support\Facades\Http;

class BizbotApiService
{
    use BizbotCommonUtils;

    /**
     * Send WhatsApp message via BizBot API.
     *
     * @param string $phone Recipient phone number.
     * @param string $message Message content.
     * @param string $apiKey API key for BizBot.
     * @param string $channelGuid Channel GUID for BizBot.
     * @return array Result array with 'ok' boolean and 'body' or 'error' keys.
     */
    public function sendMessage($phone, $message, $apiKey, $channelGuid)
    {
        if (empty($apiKey) || empty($channelGuid)) {
            return ['ok' => false, 'error' => 'Missing API key or Channel GUID'];
        }

        $formattedPhone = $this->format_phone_e164($phone);
        $url = 'https://api.bizbot.one/public/v1/chat';

        $payload = [
            'channel' => $channelGuid,
            'phone'   => '+' . $formattedPhone,
            'message' => $message,
        ];

        try {
            $response = Http::withHeaders([
                'x-api-key'    => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($url, $payload);

            $body = $response->json();

            if ($response->successful() && isset($body['id'])) {
                return ['ok' => true, 'body' => $body];
            }

            $errorMsg = $body['message'] ?? $body['error'] ?? 'Unexpected response';
            if (is_array($errorMsg)) {
                $errorMsg = json_encode($errorMsg);
            }
            
            return [
                'ok' => false, 
                'error' => "HTTP {$response->status()}: $errorMsg", 
                'response' => $body
            ];

        } catch (\Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}

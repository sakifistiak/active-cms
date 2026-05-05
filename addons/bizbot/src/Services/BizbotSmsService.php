<?php

namespace Addons\Bizbot\Services;

use Addons\Bizbot\Services\Traits\BizbotCommonUtils;
use Illuminate\Support\Facades\Http;

class BizbotSmsService
{
    use BizbotCommonUtils;

    private $apiUrl = 'http://bulksmsbd.net/api/smsapi';
    private $balanceUrl = 'http://bulksmsbd.net/api/getBalanceApi';

    /**
     * Send SMS message via SMS Provider API.
     *
     * @param string $phone Recipient phone number.
     * @param string $message Message content.
     * @param string $apiKey SMS API key / Token.
     * @param string $senderId Approved Sender ID.
     * @param string $provider SMS Provider (bulksmsbd | greenweb).
     * @return array
     */
    public function sendMessage($phone, $message, $apiKey, $senderId, $provider = 'bulksmsbd')
    {
        if (empty($apiKey)) {
            return ['ok' => false, 'error' => 'Missing SMS API Key/Token'];
        }

        if ($provider === 'bulksmsbd' && empty($senderId)) {
            return ['ok' => false, 'error' => 'Sender ID is required for BulkSMSBD'];
        }

        if (empty($phone)) {
            return ['ok' => false, 'error' => 'Phone number is required'];
        }

        $phone = $this->format_phone_e164($phone);

        if ($provider === 'greenweb') {
            return $this->sendGreenweb($phone, $message, $apiKey);
        }

        // BulkSMSBD Logic
        try {
            $response = Http::timeout(45)->get($this->apiUrl, [
                'api_key'  => $apiKey,
                'senderid' => $senderId,
                'number'   => $phone,
                'type'     => 'text',
                'message'  => $message,
            ]);

            $body = $response->json();

            // BulkSMSBD returns response_code 202 for success
            if ($response->successful() && isset($body['response_code']) && $body['response_code'] == 202) {
                return ['ok' => true, 'body' => $body];
            }

            $errorMessage = $body['error_message'] ?? 'Unknown error';
            if (is_array($errorMessage)) {
                $errorMessage = implode(', ', $errorMessage);
            }
            if (isset($body['response_code']) && $body['response_code'] != 202) {
                $errorMessage = $this->getErrorMessage($body['response_code']);
            }

            return ['ok' => false, 'error' => $errorMessage, 'response' => $body];

        } catch (\Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function sendGreenweb($phone, $message, $token)
    {
        $url = "http://api.greenweb.com.bd/api.php?json";
        
        try {
            $response = Http::timeout(45)->post($url, [
                'to'      => $phone,
                'message' => $message,
                'token'   => $token,
            ]);

            $json = $response->json();

            if (is_array($json)) {
                $first = is_array($json[0] ?? null) ? $json[0] : $json;
                $status = strtoupper($first['status'] ?? '');

                if ($status === 'SENT' || $status === 'OK') {
                    return ['ok' => true, 'body' => $json];
                }

                return ['ok' => false, 'error' => $status ?: 'API Error', 'response' => $json];
            }

            // Fallback text check logic from original plugin
            $body = $response->body();
            if (stripos($body, 'Ok') !== false || stripos($body, 'SENT') !== false) {
                return ['ok' => true, 'body' => $body];
            }

            return ['ok' => false, 'error' => $body ?: 'Empty response from GreenWeb', 'response' => $body];

        } catch (\Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function getBalance($apiKey, $provider = 'bulksmsbd')
    {
        if (empty($apiKey)) {
            return ['ok' => false, 'error' => 'API Key/Token is required'];
        }

        try {
            if ($provider === 'greenweb') {
                $url = "http://api.greenweb.com.bd/g_api.php?token={$apiKey}&balance&json";
                $response = Http::timeout(45)->get($url);
                $body = $response->json();

                if (isset($body['balance'])) {
                    return ['ok' => true, 'balance' => $body['balance']];
                }
                $rawBody = $response->body();
                return ['ok' => true, 'balance' => is_numeric($rawBody) ? $rawBody : ($rawBody ?: 'N/A')];
            } else {
                $response = Http::timeout(45)->get($this->balanceUrl, ['api_key' => $apiKey]);
                $body = $response->json();

                if (isset($body['balance'])) {
                    return ['ok' => true, 'balance' => $body['balance']];
                }
                return ['ok' => false, 'error' => $body['error_message'] ?? 'Unknown error'];
            }
        } catch (\Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function getErrorMessage($code)
    {
        $errors = [
            202  => 'SMS sent successfully',
            1002 => 'Sender ID not correct / Sender ID not approved',
            1003 => 'API key is not correct',
            1004 => 'Phone number is not correct',
            1005 => 'Internal error',
            1006 => 'Balance not available',
            1007 => 'Message too long or contains invalid characters',
            1008 => 'Number is blacklisted',
            1009 => 'Duplicate message content within short time',
            1010 => 'Message rate limit exceeded',
        ];

        return $errors[$code] ?? 'Unknown error (code: ' . $code . ')';
    }
}

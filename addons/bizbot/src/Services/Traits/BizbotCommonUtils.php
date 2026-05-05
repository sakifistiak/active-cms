<?php

namespace Addons\Bizbot\Services\Traits;

trait BizbotCommonUtils
{
    /**
     * Sanitize phone number (digits only).
     *
     * @param string $phone
     * @return string
     */
    public function clean_phone($phone)
    {
        return preg_replace('/\D/', '', $phone);
    }

    /**
     * Format phone number to E.164 (without + prefix for most comparisons, but API sends with +).
     *
     * @param string $phone
     * @return string Digits only, starting with country code (e.g., 88017...).
     */
    public function format_phone_e164($phone)
    {
        // Remove all non-digits
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Remove leading 00 if present
        if (substr($phone, 0, 2) === '00') {
            $phone = substr($phone, 2);
        }

        // Basic BD validation/fix
        if (substr($phone, 0, 5) === '88017' || substr($phone, 0, 5) === '88018' || substr($phone, 0, 5) === '88019' || substr($phone, 0, 5) === '88016' || substr($phone, 0, 5) === '88015' || substr($phone, 0, 5) === '88013' || substr($phone, 0, 5) === '88014') {
            return $phone;
        }

        // If starts with 01, add 88
        if (substr($phone, 0, 2) === '01') {
            return '88' . $phone;
        }

        return $phone;
    }

    /**
     * Prepare message by replacing placeholders.
     *
     * @param string $template
     * @param array $placeholders
     * @return string
     */
    public function resolve_placeholders($template, $placeholders)
    {
        return strtr($template, $placeholders);
    }
}

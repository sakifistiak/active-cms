<?php

namespace Addons\LicenseBypass;

class BypassRepository
{
    /**
     * Bypasses the shop repository instantiation check.
     */
    public static function instantiateShopRepository()
    {
        return true;
    }

    /**
     * Bypasses the cache initialization (license check for all addons).
     */
    public static function initializeCache()
    {
        return true;
    }

    /**
     * Bypasses the cache finalization (deactivation of addons).
     */
    public static function finalizeCache($addon)
    {
        return true;
    }

    /**
     * Bypasses basic verification.
     */
    public static function checkVerification($type, $key)
    {
        return true;
    }

    /**
     * Bypasses basic activation.
     */
    public static function checkActivation($type, $key)
    {
        return true;
    }
}

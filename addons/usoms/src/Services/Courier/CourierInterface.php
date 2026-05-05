<?php

namespace Addons\Usoms\Services\Courier;

interface CourierInterface
{
    /**
     * Send order to courier API
     * @param object $order
     * @param array $overrides (optional) Manual data triggers
     * @return array ['success' => bool, 'consignment_id' => string, 'tracking_code' => string, 'message' => string]
     */
    public function sendOrder($order, $overrides = []);

    /**
     * Get real-time status
     * @param string $consignmentId
     * @return string Status code
     */
    public function checkStatus($consignmentId);

    /**
     * Get list of supported zones/cities from API
     * @return array
     */
    public function getZones();
}

<?php

namespace Addons\Usoms\Http\Middleware;

use Closure;
use Addons\Usoms\Services\Security\OrderShieldService;
use Illuminate\Support\Facades\Log;

class CheckBlacklistMiddleware
{
    protected $orderShield;

    public function __construct(OrderShieldService $orderShield)
    {
        $this->orderShield = $orderShield;
    }

    public function handle($request, Closure $next)
    {
        // Define routes to intercept
        $targetRoutes = [
            'checkout.store_shipping_infostore',
            'payment.checkout',
            'guest_customer_info_check'
        ];

        if (in_array($request->route()->getName(), $targetRoutes)) {
            
            $phone = $request->phone;

            // If phone not in request, check if address_id provides it (Logged in user flow)
            if (!$phone && $request->address_id) {
                $address = \App\Models\Address::find($request->address_id);
                if ($address) {
                    $phone = $address->phone;
                }
            }

            if ($phone && $this->orderShield->isBlacklisted($phone)) {
                
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'result' => false,
                        'message' => 'Your phone number is flagged and cannot be used for orders. Please contact support.'
                    ], 422); // Unprocessable Entity
                }

                flash('Your phone number is flagged and cannot be used for orders. Please contact support.')->error();
                return back();
            }
        }

        return $next($request);
    }
}

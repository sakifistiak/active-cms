<?php

namespace Addons\Bizbot\Http\Controllers;

use App\Http\Controllers\CheckoutController;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Country;
use App\Models\Carrier;
use App\Models\CombinedOrder;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Utility\EmailUtility;

class BizbotCheckoutController extends CheckoutController
{
    /**
     * Override quickCheckout to fix MessageBag conversion error.
     */
    public function quickCheckout(Request $request)
    {
        try {
            if(auth()->user() == null){
                if($request->email != null){
                    $user = User::where('email', $request->email)->first();
                    if($user){ 
                        return response()->json(['result' => false, 'message' => translate('Email already exists. Please login.')]); 
                    }
                }
                
                $guest_shipping_info = $request->all();
                $country = Country::find($request->country_id);
                $guest_shipping_info['country_code'] = $country ? $country->code : '';
                
                $status = $this->createUser($guest_shipping_info);
                
                // FIX: Explicitly check for Validator object vs Integer
                if (is_object($status)) { 
                    $errors = method_exists($status, 'errors') ? $status->errors()->all() : $status->all();
                    return response()->json(['result' => false, 'message' => implode(' ', $errors)]);
                }
                
                if ($status !== 1) {
                    return response()->json(['result' => false, 'message' => translate('Registration failed completely.')]);
                }
            }
            
            $user = auth()->user();
            
            $address = Address::where('user_id', $user->id)->first();
            if(!$address){
                $address = new Address;
                $address->user_id = $user->id;
            }
            $address->address = $request->address;
            $address->country_id = $request->country_id;
            $address->city_id = $request->city_id;
            $address->area_id = $request->area_id;
            $address->postal_code = $request->postal_code ?? '0000';
            $address->phone = $request->phone; 
            
            $address->save();

            $carts = Cart::where('user_id', $user->id)->active()->get();
            if($carts->isEmpty()){
                 return response()->json(['result' => false, 'message' => translate('Cart is empty.')]);
            }
            
            // Calculate Shipping Cost and Update Address in Cart
            $shipping_info = [];
            $shipping_info['country_id'] = $address->country_id;
            $shipping_info['city_id'] = $address->city_id;
            $shipping_info['area_id'] = $address->area_id;
            
            $default_carrier_id = null;
            $default_shipping_type = 'home_delivery';
            
            if (get_setting('shipping_type') == 'carrier_wise_shipping') {
                $default_shipping_type = 'carrier';
                $zone = $address->country_id != 0 ? Country::where('id', $address->country_id)->where('status', 1)->first()?->zone_id ?? 0 : 0;
    
                $carrier_query = Carrier::where('status', 1);
                $carrier_query->whereIn('id',function ($query) use ($zone) {
                    $query->select('carrier_id')->from('carrier_range_prices')
                        ->where('zone_id', $zone);
                })->orWhere('free_shipping', 1);
                $carrier_list = $carrier_query->get();
    
                if (count($carrier_list) > 0) {
                    $default_carrier_id = $carrier_list->toQuery()->first()->id;
                }
            }
            
            foreach($carts as $key => $cart){
                if (get_setting('shipping_type') == 'carrier_wise_shipping') {
                    $cart['shipping_cost'] = getShippingCost($carts, $key, $shipping_info, $default_carrier_id);
                } else {
                    $cart['shipping_cost'] = getShippingCost($carts, $key, $shipping_info);
                }
                
                $cart->address_id = $address->id;
                $cart->shipping_type = $default_shipping_type;
                $cart->carrier_id = $default_carrier_id;
                $cart->save();
            }
            
            // Re-fetch carts to ensure changes are reflected if OrderController uses them (though it fetches from DB so saving is enough)

            (new OrderController)->store($request);
            
            $request->session()->put('payment_type', 'cart_payment');
            $data['combined_order_id'] = $request->session()->get('combined_order_id');
            $data['payment_method'] = $request->payment_option;
            $request->session()->put('payment_data', $data);

            if ($request->payment_option == 'cash_on_delivery') {
                 $combined_order = CombinedOrder::findOrFail($data['combined_order_id']);
                 foreach ($combined_order->orders as $order) {
                        $order->payment_status = 'unpaid';
                        $order->save();
                 }
                  
                 return response()->json(['result' => true, 'message' => translate('Order Placed Successfully'), 'url' => route('order_confirmed')]);
            } 
            else {
                 return response()->json(['result' => true, 'message' => translate('Redirecting...'), 'url' => route('checkout.quick_pay')]);
            }
        } catch (\Exception $e) {
            \Log::error('Bizbot Checkout Error: ' . $e->getMessage());
            return response()->json(['result' => false, 'message' => translate('Something went wrong. Please try again.')]);
        }
    }

    /**
     * Override createUser to fix 'state_id field is required' error.
     * Removes strict integer validation for state_id.
     */
    public function createUser($guest_shipping_info)
    {
        $validator = Validator::make($guest_shipping_info, [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users|max:255',
            'phone' => 'required|max:12',
            'address' => 'required|max:255',
            'country_id' => 'required|Integer',
            'state_id' => 'nullable', // Removed integer constraint to prevent issues with empty strings
            'city_id' => 'nullable',
            'area_id'  => 'nullable|integer'
        ]);

        if ($validator->fails()) {
            return $validator;
        }

        $success = 1;
        $password = substr(hash('sha512', rand()), 0, 8);
        $isEmailVerificationEnabled = get_setting('email_verification');

        // User Create
        $user = new User();
        $user->name = $guest_shipping_info['name'];
        $user->email = $guest_shipping_info['email'] ?? null;
        $user->phone = '+'.$guest_shipping_info['country_code'].$guest_shipping_info['phone'];
        $user->password = Hash::make($password);
        $user->email_verified_at = $isEmailVerificationEnabled != 1 ? date('Y-m-d H:m:s') : null;
        
        \Log::info('Creating user in checkout (Bizbot Override)', ['email' => $user->email, 'phone' => $user->phone]);
        
        $user->save();

        // Guest Account Opening and verification(if activated) eamil send
        if($user->email != null) {
            try {
                EmailUtility::customer_registration_email('registration_from_system_email_to_customer', $user, $password);
            } catch (\Exception $e) {
                 if ($user->email != null) {
                    $success = 0;
                    $user->delete();
                 }
            }
        }

        if($success == 0){
            return $success;
        }

        // Sending email verification Notification
        if($isEmailVerificationEnabled == 1 && $user->email != null){
            EmailUtility::email_verification($user, 'customer');
        }

        // Customer Account Opening Email to Admin
        if ((get_email_template_data('customer_reg_email_to_admin', 'status') == 1)) {
            try {
                EmailUtility::customer_registration_email('customer_reg_email_to_admin', $user, null);
            } catch (\Exception $e) {}
        }

        // User Address Create
        $address = new Address;
        $address->user_id       = $user->id;
        $address->address       = $guest_shipping_info['address'];
        $address->country_id    = $guest_shipping_info['country_id'];
        $address->state_id      = $guest_shipping_info['state_id'] ?? null;
        $address->city_id       = $guest_shipping_info['city_id'] ?? null;
        $address->postal_code   = $guest_shipping_info['postal_code'] ?? '0000';
        $address->area_id       = $guest_shipping_info['area_id'] ?? null;
        $address->phone         = '+'.$guest_shipping_info['country_code'].$guest_shipping_info['phone'];
        $address->longitude     = isset($guest_shipping_info['longitude']) ? $guest_shipping_info['longitude'] : null;
        $address->latitude      = isset($guest_shipping_info['latitude']) ? $guest_shipping_info['latitude'] : null;
        $address->save();

        $carts = Cart::where('temp_user_id', session('temp_user_id'))->get();
        $carts->toQuery()->update([
                'user_id' => $user->id,
                'temp_user_id' => null
            ]);
        $carts->toQuery()->active()->update([
                'address_id' => $address->id
            ]);

        auth()->login($user);

        Session::forget('temp_user_id');
        Session::forget('guest_shipping_info');

        return $success;
    }
}

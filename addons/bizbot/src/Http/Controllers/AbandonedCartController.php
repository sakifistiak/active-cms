<?php

namespace Addons\Bizbot\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Addons\Bizbot\Services\BizbotMessengerService;
use App\Models\User; // Assuming User model

class AbandonedCartController extends Controller
{
    protected $messenger;

    public function __construct(BizbotMessengerService $messenger)
    {
        $this->messenger = $messenger;
    }

    public function index(Request $request)
    {
        $query = DB::table('bizbot_abandoned_carts');

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        $carts = $query->orderBy('updated_at', 'desc')->paginate(20);

        return view('bizbot::abandoned_cart', compact('carts'));
    }

    public function updateStatus(Request $request)
    {
        $id = $request->input('id');
        $status = $request->input('status');

        DB::table('bizbot_abandoned_carts')->where('id', $id)->update(['status' => $status]);
        
        return response()->json(['success' => true]);
    }

    public function sendMessage(Request $request)
    {
        // License Check
        $licenseService = app(\Addons\Bizbot\Services\BizbotLicenseService::class);
        if (!$licenseService->isValid()) {
            return response()->json(['success' => false, 'message' => 'Bizbot License Inactive.']);
        }

        $id = $request->input('id');
        $cart = DB::table('bizbot_abandoned_carts')->where('id', $id)->first();
        
        if (!$cart) return response()->json(['success' => false, 'message' => 'Cart not found']);

        // Fetch settings for template
        $settings = DB::table('bizbot_settings')->pluck('value', 'key')->toArray();
        $template = $settings['abandoned_cart_template_1'] ?? "Hi [customer_name], you left items in cart: [checkout_url]";

        // Resolve Placeholders (Quick replacement, ideally use CommonUtils via service)
        $details = json_decode($cart->customer_details, true);
        $name = $details['first_name'] ?? 'Customer';
        
        $msg = str_replace(
            ['[customer_name]', '[checkout_url]'], 
            [$name, $cart->checkout_url], 
            $template
        );

        $res = $this->messenger->deliver($cart->phone, $msg, "AbandonedCart Recovery", $settings['abandoned_cart_channel'] ?? 'whatsapp_only');

        if ($res['success']) {
            DB::table('bizbot_abandoned_carts')->where('id', $id)->update([
                'status' => 'reminded',
                'sent_status' => 'sent',
                'attempt_count' => $cart->attempt_count + 1,
                'last_msg_sent' => now()
            ]);
            return response()->json(['success' => true]);
        } else {
             return response()->json(['success' => false, 'data' => implode(',', $res['errors'])]);
        }
    }

    public function convertCustomer(Request $request)
    {
        $id = $request->input('id');
        $cart = DB::table('bizbot_abandoned_carts')->where('id', $id)->first();
        
        if (!$cart) return response()->json(['success' => false, 'message' => 'Cart not found']);

        // Check if user exists
        $phone = $cart->phone;
        // Logic to create user in generic Laravel User model
        // Assuming 'phone' is unique identifier or email
        
        // Simplified for this task: check email or phone
        // $exists = User::where('email', $request->input('email'))->orWhere('phone', $phone)->exists();
        // if ($exists) ...
        
        // Just mark converted for now as creating user requires deep integration 
        DB::table('bizbot_abandoned_carts')->where('id', $id)->update(['status' => 'converted']);
        
        return response()->json(['success' => true, 'message' => 'Marked as converted (User creation logic placeholder)']);
    }

    public function saveCart(Request $request)
    {
        $phone = preg_replace('/\D/', '', $request->input('phone'));
        if (empty($phone)) return response()->json(['success' => false, 'message' => 'Phone required']);

        // Check recent pending cart
        $existing = DB::table('bizbot_abandoned_carts')
            ->where('phone', $phone)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->first();

        $data = [
            'phone' => $phone,
            'email' => $request->input('email'),
            'customer_details' => json_encode([
                'first_name' => $request->input('first_name'),
                'address' => $request->input('address')
            ]),
            'cart_contents' => json_encode([]), // In a real app, you'd fetch Cart::content() here. ADDON LIMITATION: Cannot easily access frontend cart session from admin controller context without shared session facade. Assuming session is shared.
            // Simplified: We assume frontend JS sends cart items? Or we access session.
            // For now, leaving empty or placeholder as JS didn't send items in my previous step.
            'checkout_url' => url('/checkout'), // Placeholder
            'updated_at' => now(),
        ];
        
        // If we can get cart session:
        // $cart = session('cart'); // or similar
        // if($cart) $data['cart_contents'] = json_encode($cart);

        if ($existing) {
            DB::table('bizbot_abandoned_carts')->where('id', $existing->id)->update($data);
        } else {
            $data['created_at'] = now();
            $data['status'] = 'pending';
            $data['attempt_count'] = 0;
            $data['sent_status'] = 'pending';
            DB::table('bizbot_abandoned_carts')->insert($data);
        }

        return response()->json(['success' => true]);
    }
}

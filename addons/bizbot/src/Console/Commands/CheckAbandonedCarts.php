<?php

namespace Addons\Bizbot\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Addons\Bizbot\Services\BizbotMessengerService;
use Addons\Bizbot\Services\Traits\BizbotCommonUtils;

class CheckAbandonedCarts extends Command
{
    use BizbotCommonUtils;

    protected $signature = 'bizbot:check-abandoned-carts';
    protected $description = 'Check and send recovery messages for abandoned carts';

    protected $messenger;

    public function __construct(BizbotMessengerService $messenger)
    {
        parent::__construct();
        $this->messenger = $messenger;
    }

    public function handle()
    {
        $settings = DB::table('bizbot_settings')->pluck('value', 'key')->toArray();
        if (empty($settings['abandoned_cart_enabled'])) return;

        $delayMin = intval($settings['abandoned_cart_delay'] ?? 60);
        $limit = 20;

        $carts = DB::table('bizbot_abandoned_carts')
            ->whereIn('status', ['pending', 'reminded'])
            ->where('attempt_count', '<', 3)
            ->limit($limit)
            ->get();

        foreach ($carts as $cart) {
            $shouldSend = false;
            $attempts = $cart->attempt_count;
            $now = time();
            $cartTime = strtotime($cart->time);

            if ($attempts == 0) {
                // 1st attempt
                if (($now - $cartTime) >= ($delayMin * 60)) $shouldSend = true;
            } elseif ($attempts == 1) {
                // 2nd attempt: 24h later
                $last = strtotime($cart->last_msg_sent ?? $cart->time);
                if (($now - $last) >= 86400) $shouldSend = true;
            } elseif ($attempts == 2) {
                // 3rd attempt: 48h later
                $last = strtotime($cart->last_msg_sent);
                if (($now - $last) >= 172800) $shouldSend = true;
            }

            if ($shouldSend) {
                $this->sendRecovery($cart, $attempts + 1, $settings);
            }
        }
    }

    private function sendRecovery($cart, $attempt, $settings)
    {
        $templateKey = ($attempt == 1) ? "abandoned_cart_template" : "abandoned_cart_template_$attempt";
        $template = $settings[$templateKey] ?? $settings['abandoned_cart_template'] ?? "Hi [customer_name], complete your order: [checkout_url]";
        
        $details = json_decode($cart->customer_details, true);
        $name = $details['first_name'] ?? 'Customer';

        $placeholders = [
            '[customer_name]' => $name,
            '[checkout_url]'  => $cart->checkout_url,
            '[site_name]'     => config('app.name'),
        ];
        
        $msg = $this->resolve_placeholders($template, $placeholders);
        $mode = $settings['abandoned_cart_channel'] ?? 'whatsapp_only';

        $res = $this->messenger->deliver($cart->phone, $msg, "AbandonedCart Auto", $mode);

        DB::table('bizbot_abandoned_carts')->where('id', $cart->id)->update([
            'last_msg_sent' => now(),
            'attempt_count' => $attempt,
            'sent_status' => $res['success'] ? 'sent' : 'failed',
            'status' => ($attempt >= 3) ? 'expired' : 'reminded'
        ]);

        $this->info("Processed Cart #{$cart->id} - Attempt $attempt");
    }
}

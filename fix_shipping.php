<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Artisan;

$settings = BusinessSetting::where('type', 'shipping_type')->get();
foreach ($settings as $setting) {
    $setting->value = 'flat_shipping_charge';
    $setting->save();
}
Artisan::call('cache:clear');
echo "Updated shipping_type to flat_shipping_charge\n";

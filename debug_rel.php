<?php
// Debug Relationship

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use Addons\OrderShield\Models\OrderDuplicate;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

DB::enableQueryLog();

echo "<h1>Debug Relationship (Last 10 Records)</h1>";

$duplicates = OrderDuplicate::latest()->take(10)->get();

if ($duplicates->isEmpty()) {
    die("No duplicate records found.");
}

foreach ($duplicates as $dup) {
    echo "<hr><h3>Duplicate ID: {$dup->id} | Target Order ID: {$dup->order_id}</h3>";
    
    // 1. Raw DB Check
    $raw = DB::table('orders')->where('id', $dup->order_id)->first();
    if ($raw) {
        echo "<span style='color:green'>[RAW DB] Found. Code: {$raw->code}</span><br>";
    } else {
        echo "<span style='color:red'>[RAW DB] NOT FOUND in table.</span><br>";
    }

    // 2. Eloquent Check
    $order = Order::find($dup->order_id);
    if ($order) {
        echo "<span style='color:green'>[Eloquent] Found.</span><br>";
    } else {
        echo "<span style='color:red'>[Eloquent] returned NULL.</span><br>";
    }

    // 3. Relationship Check
    if ($dup->order) {
        echo "<span style='color:green'>[Relationship] Loaded.</span><br>";
    } else {
        echo "<span style='color:red'>[Relationship] returned NULL.</span><br>";
    }
}

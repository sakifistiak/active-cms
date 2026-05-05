<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
Artisan::call('config:clear');
Artisan::call('cache:clear');
echo "Caches cleared! Your License Bypass should now be active.";
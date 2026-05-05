<?php

/**
 * ADAPTIVE ADDON LOADER (Zero-Touch)
 * This file handles PSR-4 autoloading and dynamic Service Provider registration for addons.
 * It uses the 'booting' hook to ensure the database connection is ready before registration.
 */

$addonsDir = base_path('addons');

if (is_dir($addonsDir)) {
    // 1. Register PSR-4 Autoloader immediately (safe, no DB touch)
    spl_autoload_register(function ($class) use ($addonsDir) {
        if (strpos($class, 'Addons\\') === 0) {
            $relativeClass = substr($class, 7);
            $parts = explode('\\', $relativeClass);
            $addonName = $parts[0];
            
            // Convert CamelCase to snake_case for directory name
            $addonDirName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $addonName));
            
            array_shift($parts);
            $path = implode(DIRECTORY_SEPARATOR, $parts);
            
            // Try src directory first
            $file = $addonsDir . DIRECTORY_SEPARATOR . $addonDirName . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $path . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
            
            // Try root of addon directory
            $file = $addonsDir . DIRECTORY_SEPARATOR . $addonDirName . DIRECTORY_SEPARATOR . $path . '.php';
            if (file_exists($file)) {
                require_once $file;
            }
        }
    });

    // 2. Defer Service Provider registration to ensure DB readiness
    app()->booting(function ($app) use ($addonsDir) {
        $dirs = array_filter(glob($addonsDir . '/*'), 'is_dir');
        foreach ($dirs as $dir) {
            $id = basename($dir);
            // Convert snake_case to CamelCase for the class name
            $className = str_replace('_', '', ucwords($id, '_'));
            $providerClass = "Addons\\{$className}\\{$className}ServiceProvider";
            
            if (class_exists($providerClass)) {
                $app->register($providerClass);
            }
        }
    });
}

return [
    'status' => 'initialized',
];

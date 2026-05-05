<?php

namespace Addons\LicenseBypass\Http\Controllers;

use App\Http\Controllers\AddonController;
use Illuminate\Http\Request;
use App\Models\BusinessSetting;
use App\Models\Addon;
use Illuminate\Support\Str;
use ZipArchive;
use Storage;
use Cache;
use DB;
use Redirect;
use Artisan;

class BypassController extends AddonController
{
    /**
     * Store a newly created resource in storage (Bypassed version)
     */
    public function store(Request $request)
    {
        Cache::forget('addons');

        if (env('DEMO_MODE') == 'On') {
            flash(translate('This action is disabled in demo mode'))->error();
            return back();
        }

        if (class_exists('ZipArchive')) {
            if ($request->hasFile('addon_zip')) {
                
                // License check bypassed
                /*
                if (! self::isLocalhostDomain()) {
                    $result = self::check_activation($request);
                    if(isset($result) && $result !== true){
                        flash($result == false ? 'Please use the same purchase key that you have registered' : $result )->warning();
                        return back();
                    }
                }
                */

                // Create update directory if not exists
                $addons_storage_dir = 'addons';
                if (!is_dir($addons_storage_dir)) {
                    mkdir($addons_storage_dir, 0777, true);
                }

                $path = Storage::disk('local')->put('addons', $request->addon_zip);
                $full_zip_path = base_path('public/' . $path);

                if (!file_exists($full_zip_path)) {
                    flash(translate('Uploaded file not found on server.'))->error();
                    return back();
                }

                // Open ZIP and Find config.json index
                $zip = new ZipArchive;
                if ($zip->open($full_zip_path) !== true) {
                    flash(translate('Could not open the uploaded ZIP file.'))->error();
                    return back();
                }

                $config_index = -1;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry_name = $zip->getNameIndex($i);
                    if (basename($entry_name) === 'config.json' && strpos($entry_name, '__MACOSX') === false) {
                        $config_index = $i;
                        break;
                    }
                }

                if ($config_index === -1) {
                    $zip->close();
                    flash(translate('Invalid addon ZIP structure. config.json not found inside the ZIP.'))->error();
                    return back();
                }

                // Determine the root directory of the addon inside the ZIP
                $config_entry_name = $zip->getNameIndex($config_index);
                $addon_internal_path = dirname($config_entry_name);
                if ($addon_internal_path === '.') {
                    $addon_internal_path = '';
                }

                // Extract to temp folder
                $random_dir = Str::random(10);
                $temp_base = base_path('temp/' . $random_dir);
                $extract_path = $temp_base . '/addons';

                if (!is_dir($temp_base)) {
                    mkdir($temp_base, 0777, true);
                }

                if ($zip->extractTo($extract_path) !== true) {
                    $zip->close();
                    flash(translate('Failed to extract ZIP file.'))->error();
                    return back();
                }
                $zip->close();

                // Path to config.json and addon directory
                $config_file = $extract_path . '/' . ($addon_internal_path ? $addon_internal_path . '/' : '') . 'config.json';
                $dir = trim($addon_internal_path, '/');

                if (!file_exists($config_file)) {
                    flash(translate('Extracted config.json not found.'))->error();
                    return back();
                }

                $str = file_get_contents($config_file);
                $json = json_decode($str, true);

                if (version_compare( BusinessSetting::where('type', 'current_version')->first()->value,$json['minimum_item_version'], '>=')){
                    if (count(Addon::where('unique_identifier', $json['unique_identifier'])->get()) == 0) {
                        $addon = new Addon;
                        $addon->name = $json['name'];
                        $addon->unique_identifier = $json['unique_identifier'];
                        $addon->version = $json['version'];
                        $addon->activated = 1;
                        $addon->image = $json['addon_banner'];
                        $addon->purchase_code = $request->purchase_code;
                        $addon->save();

                        // Create new directories.
                        if (!empty($json['directory'])) {
                            foreach ($json['directory'][0]['name'] as $directory) {
                                if (is_dir(base_path($directory)) == false) {
                                    mkdir(base_path($directory), 0777, true);
                                }
                            }
                        }

                        // Create/Replace new files.
                        if (!empty($json['files'])) {
                            foreach ($json['files'] as $file) {
                                copy(base_path('temp/' . $random_dir . '/' . $file['root_directory']), base_path($file['update_directory']));
                            }
                        }
                        // Create/Replace new folders.
                        if (!empty($json['folders'])) {
                            foreach ($json['folders'] as $folder) {
                                $sourceFolder = base_path('temp/' . $random_dir . '/' . $folder['root_directory']);
                                $destinationFolder = base_path($folder['update_directory']);
                                $this->copyFolder($sourceFolder, $destinationFolder);
                            }
                        }
                        // Run sql modifications
                        $sql_path = base_path('temp/' . $random_dir . '/addons/' . $dir . '/sql/update.sql');
                        if (file_exists($sql_path)) {
                            \DB::unprepared(file_get_contents($sql_path));
                        }

                        // Run Laravel Migrations
                        try {
                            Artisan::call('migrate', [
                                '--path' => 'addons/' . $json['unique_identifier'] . '/database/migrations',
                                '--force' => true,
                            ]);
                        } catch (\Exception $e) {}

                        flash(translate('Addon installed successfully'))->success();
                        return redirect()->route('addons.index');
                    } else {
                        $addon = Addon::where('unique_identifier', $json['unique_identifier'])->first();

                        if ($json['unique_identifier'] == 'delivery_boy' && $addon->version < 3.3) {
                            $dir_path = base_path('resources/views/delivery_boys');
                            foreach (glob($dir_path . "/*.*") as $filename) {
                                if (is_file($filename)) {
                                    unlink($filename);
                                }
                            }
                        }

                        // Create new directories.
                        if (!empty($json['directory'])) {
                            foreach ($json['directory'][0]['name'] as $directory) {
                                if (is_dir(base_path($directory)) == false) {
                                    mkdir(base_path($directory), 0777, true);
                                }
                            }
                        }

                        // Create/Replace new files.
                        if (!empty($json['files'])) {
                            foreach ($json['files'] as $file) {
                                copy(base_path('temp/' . $random_dir . '/' . $file['root_directory']), base_path($file['update_directory']));
                            }
                        }
                        // Create/Replace new folders.
                        if (!empty($json['folders'])) {
                            foreach ($json['folders'] as $folder) {
                                $sourceFolder = base_path('temp/' . $random_dir . '/' . $folder['root_directory']);
                                $destinationFolder = base_path($folder['update_directory']);
                                $this->copyFolder($sourceFolder, $destinationFolder);
                            }
                        }

                        for ($i = (float)$addon->version + 0.05; $i <= (float)$json['version']; $i = $i + 0.1) {
                            $sql_version = $i + 0.05;
                            $sql_path = base_path('temp/' . $random_dir . '/addons/' . $dir . '/sql/' . $sql_version . '.sql');
                            if (file_exists($sql_path)) {
                                \DB::unprepared(file_get_contents($sql_path));
                            }
                        }

                        // Run Laravel Migrations
                        try {
                            Artisan::call('migrate', [
                                '--path' => 'addons/' . $json['unique_identifier'] . '/database/migrations',
                                '--force' => true,
                            ]);
                        } catch (\Exception $e) {}

                        $addon->version = $json['version'];
                        $addon->name = $json['name'];
                        $addon->image = $json['addon_banner'];
                        $addon->purchase_code = $request->purchase_code;
                        $addon->save();

                        flash(translate('This addon is updated successfully'))->success();
                        return redirect()->route('addons.index');
                    }
                } else {
                    flash(translate('This version is not capable of installing Addons, Please update.'))->error();
                    return redirect()->route('addons.index');
                }
            }
        } else {
            flash(translate('Please enable ZipArchive extension.'))->error();
            return back();
        }
    }

    public function activation(Request $request)
    {
        if (env('DEMO_MODE') == 'On') {
            flash(translate('This action is disabled in demo mode'))->error();
            return 0;
        }
        $addon = Addon::find($request->id);
        $addon->activated = $request->status;
        $addon->save();

        Cache::forget('addons');

        return 1;
    }
}

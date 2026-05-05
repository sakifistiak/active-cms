<?php

namespace Addons\Bizbot\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class InjectAdminMenu
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Check if response is HTML and we are in admin panel
        // Use generic check or specific route matching
        if ($response instanceof \Illuminate\Http\Response && $request->is('admin*') && !$request->ajax()) {
            
            $content = $response->getContent();
            $sidebarHtml = view('bizbot::partials.sidebar')->render();
            
            if (empty(trim($sidebarHtml))) return $response;

            // Anchor Logic (Same as USOMS to ensure consistency)
            $mainMenuId = 'id="main-menu"';
            $menuPos = strpos($content, $mainMenuId);
            
            $injected = false;

            if ($menuPos !== false) {
                // Try to inject after Dashboard
                $dashboardPath = route('admin.dashboard', [], false); 
                $dashboardPos = strpos($content, $dashboardPath, $menuPos);
                
                if ($dashboardPos !== false) {
                    $closeLiPos = strpos($content, '</li>', $dashboardPos);
                    if ($closeLiPos !== false) {
                        $insertionPos = $closeLiPos + 5; 
                        $content = substr_replace($content, "\n" . $sidebarHtml, $insertionPos, 0);
                        $injected = true;
                    }
                } 
                
                // Fallback: Start of menu
                if (!$injected) {
                     $ulEndPos = strpos($content, '>', $menuPos);
                     if ($ulEndPos !== false) {
                        $content = substr_replace($content, "\n" . $sidebarHtml, $ulEndPos + 1, 0);
                        $injected = true;
                     }
                }
            }
            
            if ($injected) {
                // Check License Status and Inject Warning
                $licenseService = app(\Addons\Bizbot\Services\BizbotLicenseService::class);
                if (!$licenseService->isValid()) {
                    // Don't show on settings page to avoid clutter
                    if (!$request->routeIs('bizbot.settings')) {
                        $alertHtml = '<div class="alert alert-danger text-center" style="margin: 0; border-radius: 0;">
                            <strong>BizBot License Inactive:</strong> Please <a href="'.route('bizbot.settings').'" class="alert-link">activate your license</a> to receive updates and support.
                        </div>';
                        
                        // Inject at top of body or after header
                        // Assuming standard admin layout, maybe just prepend to content
                        // Helper: find where main content starts? 
                        // Simpler: Inject after <nav ...> or just at top of body for visibility
                        $content = str_replace('<!-- Navbar -->', $alertHtml . "\n<!-- Navbar -->", $content);
                    }
                }

                $response->setContent($content);
            }
        }

        return $response;
    }
}

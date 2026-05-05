<?php

namespace Addons\Usoms\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InjectAdminMenu
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Check if response is a View or HTML Response
        if ($response instanceof \Illuminate\Http\Response && $request->is('admin*') && !$request->ajax()) {
            
            $content = $response->getContent();
            
            \Log::info('InjectAdminMenu: Middleware Handling Request. Content Length: ' . strlen($content));

            // 1. Inject Menu HTML (Server-Side)
            $sidebarHtml = view('usoms::partials.sidebar')->render();
            
            if (empty(trim($sidebarHtml))) {
                \Log::warning('InjectAdminMenu: Sidebar HTML is empty. Is the USOMS addon activated?');
            }

            $injected = false;

            // Anchor: Inject AFTER the Dashboard menu item
            // 1. Find start of main menu to ensure we are inside the list and skip the Logo link
            $mainMenuId = 'id="main-menu"';
            $menuPos = strpos($content, $mainMenuId);
            
            if ($menuPos !== false) {
                // 2. Search for the Dashboard RELATIVE URL *after* the menu start
                // We use relative path to avoid http/https mismatches
                $dashboardPath = route('admin.dashboard', [], false); // e.g., "/admin/dashboard"
                
                // Allow for potentially encoded entities or differences in quotes, just search for the path
                $dashboardPos = strpos($content, $dashboardPath, $menuPos);
                
                if ($dashboardPos !== false) {
                    // 3. Find the closing </li> tag of the Dashboard item
                    // This assumes the dashboard <li> does not contain nested <ul> or other </li> tags before its own closing.
                    // Given the structure of the dashboard link, this is safe.
                    $closeLiPos = strpos($content, '</li>', $dashboardPos);
                    
                    if ($closeLiPos !== false) {
                        // Inject AFTER the closing </li>
                        $insertionPos = $closeLiPos + 5; // length of </li>
                        $content = substr_replace($content, "\n" . $sidebarHtml, $insertionPos, 0);
                        $injected = true;
                         \Log::info('InjectAdminMenu: Injected AFTER Dashboard item (Relative URL Anchor).');
                    }
                } 
                
                // Fallback: If Dashboard link not found, inject at START of menu
                if (!$injected) {
                     $ulEndPos = strpos($content, '>', $menuPos);
                     if ($ulEndPos !== false) {
                        $content = substr_replace($content, "\n" . $sidebarHtml, $ulEndPos + 1, 0);
                        $injected = true;
                         \Log::warning('InjectAdminMenu: Dashboard anchor not found ("' . $dashboardPath . '"). Fallback to start of menu.');
                     }
                }
            } else {
                 \Log::warning('InjectAdminMenu: Could not find id="main-menu". Injection failed.');
            }
            
            if (!$injected) {
                // Last Resort: Search for the closing of the sidebar overlay and prepend
                $overlayAnchor = '<div class="aiz-sidebar-overlay">';
                if (strpos($content, $overlayAnchor) !== false) {
                    // We are outside the list here, likely between </div> and <div>.
                    // This will render the menu item OUTSIDE the <ul> which breaks styling.
                    // But better than bottom of page.
                    // To fix styling, we'd need to wrap it in <ul class="aiz-side-nav-list">? 
                    // No, that creates a new list. 
                    // Let's NOT use the desperation append to end of file, it's useless.
                    \Log::info('InjectAdminMenu: FAILED to find any valid anchor. Aborting injection to avoid breaking layout.');
                }
            }

            // 2. Inject Notification Scripts (Client-Side Logic)
            $script = view('usoms::partials.menu_script')->render();
            if (strpos($content, '</body>') !== false) {
                $content = str_replace('</body>', $script . '</body>', $content);
            } else {
                $content .= $script;
            }
            
            $response->setContent($content);
        }

        return $response;
    }
}

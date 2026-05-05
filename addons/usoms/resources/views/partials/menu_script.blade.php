<script>
    (function() {
        // --- Menu Event Listeners ---
        // Since menu is now injected server-side, we just need to bind events to the existing element.
        var injectedElement = document.querySelector('.usoms-menu-item');

        if (injectedElement) {
            function toggleMenu(e) {
                e.preventDefault();
                var parent = this.parentElement;
                var subMenu = parent.querySelector('ul');
                if (subMenu) {
                    parent.classList.toggle('mm-active');
                    subMenu.classList.toggle('mm-show');
                    if (subMenu.classList.contains('mm-show')) {
                        subMenu.style.height = 'auto';
                        subMenu.style.display = 'block';
                    } else {
                        subMenu.style.height = '0px';
                        subMenu.style.display = 'none';
                    }
                }
            }

            var mainLink = injectedElement.querySelector('a.aiz-side-nav-link');
            if (mainLink) mainLink.addEventListener('click', toggleMenu);

            var subOpeners = injectedElement.querySelectorAll('.usoms-submenu-opener > a.aiz-side-nav-link');
            subOpeners.forEach(function(link) {
                link.addEventListener('click', toggleMenu);
            });
            
            // Ensure submenus are hidden initially if not active (handled by CSS/Server usually, but good safeguard)
            var subMenus = injectedElement.querySelectorAll('ul.aiz-side-nav-list');
                // Don't force hide if they are already active, but default behavior:
                // subMenus.forEach(function(ul) { ul.style.display = 'none'; });
        }

        // --- Fetch Low Stock Data & Inject Header Notification ---
        fetch('{{ route("usoms.stock.low_count") }}')
        .then(response => response.json())
        .then(data => {
            if(data.count > 0) {
               // Sidebar Badge
               if (injectedElement) {
                   var links = injectedElement.querySelectorAll('a.aiz-side-nav-link');
                   links.forEach(function(link) {
                       var textSpan = link.querySelector('.aiz-side-nav-text');
                       if(textSpan && textSpan.innerText.includes('Stock Intelligence')) {
                           if(!link.querySelector('.badge-danger')) {
                               var badge = '<span class="badge badge-inline badge-danger ml-2">' + data.count + '</span>';
                               textSpan.insertAdjacentHTML('afterend', badge);
                           }
                           var mainText = injectedElement.querySelector('.aiz-side-nav-text');
                           if(mainText && !mainText.parentNode.querySelector('.badge-dot')) {
                                mainText.insertAdjacentHTML('afterend', '<span class="badge badge-dot badge-danger ml-auto my-auto"></span>');
                                
                                // Hide arrow if notification is present (User Request)
                                var arrow = mainText.parentNode.querySelector('.aiz-side-nav-arrow');
                                if(arrow) arrow.style.display = 'none';
                           }
                       }
                   });
               }

               // Header Notification Injection
               try {
                   var lowStockCount = data.count;
                   
                   function injectStockAlert() {
                       var viewAllLink = document.querySelector('a[href*="admin/all-notifications"]');
                       
                       // Fallback search for "View All Notifications"
                       if(!viewAllLink) {
                           var allLinks = document.querySelectorAll('a');
                           for(var i=0; i<allLinks.length; i++) {
                               if(allLinks[i].innerText.includes('View All Notifications')) {
                                   viewAllLink = allLinks[i];
                                   break;
                               }
                           }
                       }
                       
                       if(!viewAllLink) return;

                       var dropdownMenu = viewAllLink.closest('.dropdown-menu');
                       if(!dropdownMenu) return;

                       // Prevent duplicate injection
                       if(dropdownMenu.querySelector('.usoms-low-stock-alert')) return;
                       
                       var alertHtml = `
                           <div class="usoms-low-stock-alert list-group list-group-flush border-bottom bg-white" style="border-bottom: 2px solid #ddd !important;">
                               <a href="{{ route('usoms.stock.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                                   <div class="fs-18 mr-3 text-danger">
                                        <i class="las la-exclamation-triangle"></i>
                                   </div>
                                   <div>
                                       <h6 class="mb-0 text-danger fs-14 fw-600">Low Stock Alert</h6>
                                       <p class="mb-0 small text-muted">There are <b>` + lowStockCount + `</b> items with low stock.</p>
                                   </div>
                               </a>
                           </div>
                       `;
                       
                       dropdownMenu.insertAdjacentHTML('afterbegin', alertHtml);
                       
                       // Ensure Red Dot on Bell
                       var dropdown = dropdownMenu.closest('.dropdown');
                       if(dropdown) {
                           var bellBtn = dropdown.querySelector('.dropdown-toggle');
                           if(bellBtn) {
                               var badgeContainer = bellBtn.querySelector('.position-relative');
                               if(badgeContainer && !badgeContainer.querySelector('.badge-dot')) {
                                   badgeContainer.insertAdjacentHTML('beforeend', '<span class="badge badge-sm badge-dot badge-circle badge-danger position-absolute absolute-top-right"></span>');
                               }
                           }
                       }
                   }

                   injectStockAlert();
                   // Keep checking (polling) for dynamic loaded header
                   setInterval(injectStockAlert, 1000);
                   
               } catch(e) {
                   console.error("USOMS: Header notification injection failed", e);
               }
            }
        })
        .catch(err => {
            console.error("USOMS Fetch Error:", err);
        });
    })();
</script>

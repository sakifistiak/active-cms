@if(addon_is_activated('usoms'))
<li class="aiz-side-nav-item">
    <a href="#" class="aiz-side-nav-link">
        <div class="aiz-side-nav-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16">
                <path id="_0339d7f72e6ebf7daea77d00de6c6177" data-name="0339d7f72e6ebf7daea77d00de6c6177" d="M12.2,17H9a.533.533,0,0,1-.533-.533v-1.6a1.067,1.067,0,1,0-2.133,0v1.6A.533.533,0,0,1,5.8,17H2.6A1.6,1.6,0,0,1,1,15.4V12.2a.533.533,0,0,1,.533-.533h1.6a1.067,1.067,0,1,0,0-2.133h-1.6A.533.533,0,0,1,1,9V5.8A1.6,1.6,0,0,1,2.6,4.2H5.267V3.133a2.133,2.133,0,1,1,4.267,0V4.2H12.2a1.6,1.6,0,0,1,1.6,1.6V8.467h1.067a2.133,2.133,0,1,1,0,4.267H13.8V15.4A1.6,1.6,0,0,1,12.2,17ZM9.533,15.933H12.2a.533.533,0,0,0,.533-.533V12.2a.533.533,0,0,1,.533-.533h1.6a1.067,1.067,0,1,0,0-2.133h-1.6A.533.533,0,0,1,12.733,9V5.8a.533.533,0,0,0-.533-.533H9a.533.533,0,0,1-.533-.533v-1.6a1.067,1.067,0,1,0-2.133,0v1.6a.533.533,0,0,1-.533.533H2.6a.533.533,0,0,0-.533.533V8.467H3.133a2.133,2.133,0,0,1,0,4.267H2.067V15.4a.533.533,0,0,0,.533.533H5.267V14.867a2.133,2.133,0,0,1,4.267,0Z" transform="translate(-1 -1)" fill="#575b6a"/>
            </svg>
        </div>
        <span class="aiz-side-nav-text">USOMS Hub</span>
        <span class="aiz-side-nav-arrow"></span>
    </a>
    <ul class="aiz-side-nav-list level-2">
    <li class="aiz-side-nav-item">
        <a href="{{ route('usoms.dashboard') }}" class="aiz-side-nav-link {{ Route::currentRouteName() == 'usoms.dashboard' ? 'active' : '' }}">
            <span class="aiz-side-nav-text">{{ translate('Analytics Dashboard') }}</span>
        </a>
    </li>
        <!-- Stock Intelligence -->
        <li class="aiz-side-nav-item">
            <a href="{{ route('usoms.stock.index') }}" class="aiz-side-nav-link">
                <span class="aiz-side-nav-text">Stock Intelligence</span>
            </a>
        </li>
        
        <!-- Courier Hub -->
        <li class="aiz-side-nav-item">
            <a href="#" class="aiz-side-nav-link">
                <span class="aiz-side-nav-text">Courier Operations</span>
                <span class="aiz-side-nav-arrow"></span>
            </a>
            <ul class="aiz-side-nav-list level-3">
                <li class="aiz-side-nav-item">
                    <a href="{{ route('usoms.courier.index') }}" class="aiz-side-nav-link">
                        <span class="aiz-side-nav-text">Shipments</span>
                    </a>
                </li>
                <li class="aiz-side-nav-item">
                    <a href="{{ route('usoms.courier.config') }}" class="aiz-side-nav-link">
                        <span class="aiz-side-nav-text">Configuration</span>
                    </a>
                </li>
                <li class="aiz-side-nav-item">
                    <a href="{{ route('usoms.courier.mapping') }}" class="aiz-side-nav-link">
                        <span class="aiz-side-nav-text">Zone Mappings</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Order Shield -->
        <li class="aiz-side-nav-item">
            <a href="#" class="aiz-side-nav-link">
                <span class="aiz-side-nav-text">Order Shield</span>
                <span class="aiz-side-nav-arrow"></span>
            </a>
            <ul class="aiz-side-nav-list level-3">
                <li class="aiz-side-nav-item">
                    <a href="{{ route('usoms.security.dashboard') }}" class="aiz-side-nav-link">
                        <span class="aiz-side-nav-text">Security Dashboard</span>
                    </a>
                </li>
                <li class="aiz-side-nav-item">
                    <a href="{{ route('usoms.security.blacklist') }}" class="aiz-side-nav-link">
                        <span class="aiz-side-nav-text">Blacklist</span>
                    </a>
                </li>
            </ul>
        </li>

        <!-- Reports -->
        <li class="aiz-side-nav-item">
            <a href="{{ route('usoms.reports.index') }}" class="aiz-side-nav-link">
                <span class="aiz-side-nav-text">Reports</span>
            </a>
        </li>
    </ul>
</li>
@endif

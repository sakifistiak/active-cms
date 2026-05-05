@if(isset($bizbot_license_status) && $bizbot_license_status !== 'valid')
<div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; display: flex; justify-content: center; align-items: center;">
    <div style="background: white; padding: 3rem; border-radius: 1rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); text-align: center; max-width: 500px; width: 90%;">
        <div style="width: 80px; height: 80px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>
        <h2 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-bottom: 1rem;">License Validation Required</h2>
        <p style="color: #64748b; font-size: 1rem; line-height: 1.5; margin-bottom: 2rem;">
            Please activate your <strong>BizBot License</strong> to unlock this feature and continue using the application.
        </p>

        <form action="{{ route('bizbot.license.activate') }}" method="POST" style="margin-top: 1.5rem;">
            @csrf
            
            @if(session('error'))
                <div style="background-color: #fef2f2; color: #dc2626; padding: 0.75rem; border-radius: 0.5rem; font-size: 0.875rem; margin-bottom: 1rem; text-align: left; border: 1px solid #fecaca;">
                    <i class="las la-exclamation-circle mr-1"></i> {{ session('error') }}
                </div>
            @endif

            <div style="margin-bottom: 1rem; text-align: left;">
                <input type="text" name="license_key" placeholder="Enter your license key" required 
                    style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; font-size: 0.875rem; outline: none; transition: border-color 0.2s;">
            </div>
            <button type="submit" 
                style="width: 100%; background: #0f172a; color: white; padding: 0.75rem 1rem; border: none; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem; cursor: pointer; transition: background 0.2s;">
                Activate License
            </button>
        </form>
    </div>
</div>
@endif

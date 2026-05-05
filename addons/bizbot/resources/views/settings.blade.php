@extends('backend.layouts.app')

@section('content')
@include('bizbot::partials.license_overlay')
<style>
    /* Shadcn-like Custom Styles */
    :root {
        --shadcn-primary: #0f172a; /* Slate 900 */
        --shadcn-primary-fg: #f8fafc; /* Slate 50 */
        --shadcn-muted: #f1f5f9; /* Slate 100 */
        --shadcn-muted-fg: #64748b; /* Slate 500 */
        --shadcn-border: #e2e8f0; /* Slate 200 */
        --shadcn-input: #e2e8f0;
        --shadcn-ring: #94a3b8; /* Slate 400 */
        --shadcn-radius: 0.5rem;
    }

    .shadcn-container {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
        color: #0f172a;
    }

    /* Card Styling */
    .shadcn-card {
        background-color: white;
        border-radius: var(--shadcn-radius);
        border: 1px solid var(--shadcn-border);
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        margin-bottom: 1.5rem;
    }
    .shadcn-card-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--shadcn-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .shadcn-card-title {
        font-size: 1.5rem;
        font-weight: 600;
        letter-spacing: -0.025em;
        margin: 0;
    }
    .shadcn-card-body {
        padding: 1.5rem;
    }

    /* Form Elements */
    .shadcn-label {
        font-size: 0.875rem;
        font-weight: 500;
        margin-bottom: 0.5rem;
        display: block;
        color: #0f172a;
    }
    .shadcn-input, .shadcn-select, .shadcn-textarea {
        display: flex;
        width: 100%;
        border-radius: 0.375rem; /* 6px */
        border: 1px solid var(--shadcn-input);
        background-color: white;
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        line-height: 1.25rem;
        transition: all 0.15s ease;
    }
    .shadcn-textarea {
        min-height: 80px;
        height: auto;
    }
    .shadcn-input, .shadcn-select {
        height: 2.5rem;
    }
    .shadcn-input:focus, .shadcn-select:focus, .shadcn-textarea:focus {
        outline: none;
        border-color: var(--shadcn-primary);
        box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.1);
    }
    
    /* Buttons */
    .shadcn-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        font-weight: 500;
        height: 2.5rem;
        padding: 0 1rem;
        transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out;
        cursor: pointer;
        text-decoration: none;
        border: none;
        white-space: nowrap;
    }
    .shadcn-btn-primary {
        background-color: var(--shadcn-primary);
        color: var(--shadcn-primary-fg);
    }
    .shadcn-btn-primary:hover {
        background-color: rgba(15, 23, 42, 0.9);
        color: white;
    }
    .shadcn-btn-outline {
        border: 1px solid var(--shadcn-border);
        background-color: white;
        color: #0f172a;
    }
    .shadcn-btn-outline:hover {
        background-color: var(--shadcn-muted);
    }
    .shadcn-btn-ghost {
        background-color: transparent;
        color: #0f172a;
    }
    .shadcn-btn-ghost:hover {
        background-color: var(--shadcn-muted);
    }

    /* Section Title */
    .section-title {
        font-size: 1.125rem; /* 18px */
        font-weight: 600;
        margin-bottom: 1rem;
        color: #0f172a;
    }
    
    .test-connection-box {
        background-color: var(--shadcn-muted);
        border: 1px solid var(--shadcn-border);
        border-radius: var(--shadcn-radius);
        padding: 1rem;
    }

    /* Bootstrap 4 Switch Override to look modernized */
    .custom-switch {
        padding-left: 3.5rem;
        min-height: 1.5rem;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
    }
    
    .custom-switch .custom-control-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: #0f172a;
        line-height: 1.5rem;
        cursor: pointer;
    }

    .custom-switch .custom-control-label::before {
        left: -3.5rem;
        top: 0;
        height: 1.5rem;
        width: 3rem;
        border-radius: 9999px;
        background-color: #e2e8f0;
        border: 1px solid #e2e8f0;
        transition: background-color .15s ease-in-out, border-color .15s ease-in-out;
        box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.06);
    }

    .custom-switch .custom-control-label::after {
        top: 2px;
        left: calc(-3.5rem + 2px);
        width: calc(1.5rem - 4px);
        height: calc(1.5rem - 4px);
        border-radius: 50%;
        background-color: white;
        transform: translateX(0);
        transition: transform .15s ease-in-out;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    }

    .custom-switch .custom-control-input:checked ~ .custom-control-label::before {
        background-color: var(--shadcn-primary);
        border-color: var(--shadcn-primary);
        box-shadow: none;
    }

    .custom-switch .custom-control-input:checked ~ .custom-control-label::after {
        transform: translateX(1.5rem);
    }
    
    .custom-switch .custom-control-input:disabled ~ .custom-control-label::before {
        background-color: #f1f5f9;
        cursor: not-allowed;
    }


    /* Helper for spacing */
    .mb-6 { margin-bottom: 1.5rem; }

    /* Custom Badges */
    .shadcn-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 9999px;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1;
        white-space: nowrap;
    }
    .shadcn-badge-success {
        background-color: #dcfce7; /* green-100 */
        color: #166534; /* green-800 */
        border: 1px solid #bbf7d0;
    }
    .shadcn-badge-warning {
        background-color: #fef9c3; /* yellow-100 */
        color: #854d0e; /* yellow-800 */
        border: 1px solid #fde047;
    }
</style>

<div class="container-fluid shadcn-container">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="shadcn-card">
                <div class="shadcn-card-header">
                    <h3 class="shadcn-card-title">BizBot Settings</h3>
                    <div class="d-flex gap-2">
                        <a href="{{ route('bizbot.bulk') }}" class="shadcn-btn shadcn-btn-outline mr-2">Bulk Sender</a>
                        <a href="{{ route('bizbot.abandoned_cart') }}" class="shadcn-btn shadcn-btn-outline">Abandoned Cart</a>
                    </div>
                </div>
                <div class="shadcn-card-body">
                    @if(session('success'))
                        <div class="alert alert-success mb-4" style="border-radius: 0.5rem;">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger mb-4" style="border-radius: 0.5rem;">{{ session('error') }}</div>
                    @endif
                    @if(session('warning'))
                        <div class="alert alert-warning mb-4" style="border-radius: 0.5rem;">{{ session('warning') }}</div>
                    @endif

                    <form action="{{ route('bizbot.settings.save') }}" method="POST">
                        @csrf
                        
                        <div class="row">
                            <!-- License Activation -->
                            <div class="col-12 mb-6">
                                <h4 class="section-title">License Activation</h4>
                                <div class="p-4 bg-gray-50 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <div>
                                            <label class="shadcn-label" style="font-size: 1rem;">License Status</label>
                                            <div class="d-flex align-items-center gap-2 mt-1">
                                                <span class="shadcn-badge shadcn-badge-{{ ($settings['license_status'] ?? '') == 'valid' ? 'success' : 'warning' }} mr-2">
                                                    {{ ucfirst($settings['license_status'] ?? 'Inactive') }}
                                                </span>
                                                @if(!empty($settings['license_expiry']))
                                                    <small class="text-muted"><i class="las la-clock mr-1"></i>Expires: {{ $settings['license_expiry'] }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group mb-0">
                                        @if(($settings['license_status'] ?? '') == 'valid')
                                            <div class="d-flex justify-content-between align-items-center bg-white border rounded p-3">
                                                <div class="d-flex align-items-center">
                                                    <i class="las la-check-circle text-success" style="font-size: 24px; margin-right: 10px;"></i>
                                                    <div>
                                                        <span class="d-block font-weight-bold text-dark">License Active</span>
                                                        <small class="text-muted">
                                                            {{ isset($settings['license_key']) ? str_repeat('*', 16) . substr($settings['license_key'], -4) : '********************' }}
                                                        </small>
                                                    </div>
                                                </div>
                                                <button type="submit" formaction="{{ route('bizbot.license.deactivate') }}" class="shadcn-btn shadcn-btn-outline text-danger border-danger hover-danger">
                                                    Deactivate
                                                </button>
                                            </div>
                                        @else
                                            <label class="shadcn-label">License Key</label>
                                            <div class="d-flex">
                                                <div class="flex-grow-1 position-relative">
                                                    <span style="position: absolute; left: 10px; top: 10px; color: #94a3b8;">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                                                    </span>
                                                    <input type="text" name="license_key" class="shadcn-input" value="{{ $settings['license_key'] ?? '' }}" placeholder="Enter your license key here..." style="padding-left: 36px; border-top-right-radius: 0; border-bottom-right-radius: 0; border-right: 0;">
                                                </div>
                                                <button type="submit" formaction="{{ route('bizbot.license.activate') }}" class="shadcn-btn shadcn-btn-primary" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                                                    Activate License
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Settings Section (Only visible if License is Valid) -->
                            @if(($settings['license_status'] ?? '') == 'valid')
                            
                            <!-- WhatsApp Settings -->
                            <div class="col-md-6 mb-6">
                                <h4 class="section-title">WhatsApp Configuration</h4>
                                <div class="mb-4">
                                    <label class="shadcn-label">API Key</label>
                                    <input type="password" name="api_key" class="shadcn-input" value="{{ $settings['api_key'] ?? '' }}" placeholder="Enter your WhatsApp API Key">
                                </div>
                                <div class="mb-4">
                                    <label class="shadcn-label">Channel GUID</label>
                                    <input type="text" name="guid" class="shadcn-input" value="{{ $settings['guid'] ?? '' }}" placeholder="Enter Channel GUID">
                                </div>
                                
                                <div class="test-connection-box">
                                    <label class="shadcn-label mb-2">Test Connection</label>
                                    <div class="d-flex">
                                        <input type="text" id="test_phone" class="shadcn-input" placeholder="Phone (e.g. 88017...)" style="border-top-right-radius: 0; border-bottom-right-radius: 0; border-right: none;">
                                        <button type="button" class="shadcn-btn shadcn-btn-primary" id="btn_test_conn" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">Send Test</button>
                                    </div>
                                    <small id="test_res" class="text-muted mt-2 d-block font-italic"></small>
                                </div>
                            </div>

                            <!-- SMS Settings -->
                            <div class="col-md-6 mb-6">
                                <h4 class="section-title">SMS Configuration</h4>
                                
                                <div class="custom-control custom-switch mb-4">
                                    <input type="checkbox" class="custom-control-input" name="sms_enabled" value="1" id="sms_enabled" {{ !empty($settings['sms_enabled']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="sms_enabled">Enable SMS Integration</label>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="shadcn-label">Provider</label>
                                    <select name="sms_provider" class="shadcn-select">
                                        <option value="bulksmsbd" {{ ($settings['sms_provider'] ?? '') == 'bulksmsbd' ? 'selected' : '' }}>BulkSMSBD</option>
                                        <option value="greenweb" {{ ($settings['sms_provider'] ?? '') == 'greenweb' ? 'selected' : '' }}>GreenWeb</option>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="shadcn-label">Messaging Mode</label>
                                    <select name="messaging_mode" class="shadcn-select">
                                        <option value="whatsapp_only" {{ ($settings['messaging_mode'] ?? '') == 'whatsapp_only' ? 'selected' : '' }}>WhatsApp Only</option>
                                        <option value="sms_only" {{ ($settings['messaging_mode'] ?? '') == 'sms_only' ? 'selected' : '' }}>SMS Only</option>
                                        <option value="whatsapp_sms_fallback" {{ ($settings['messaging_mode'] ?? '') == 'whatsapp_sms_fallback' ? 'selected' : '' }}>WhatsApp -> SMS Fallback</option>
                                        <option value="whatsapp_sms_both" {{ ($settings['messaging_mode'] ?? '') == 'whatsapp_sms_both' ? 'selected' : '' }}>Send Both</option>
                                    </select>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 mb-4">
                                        <label class="shadcn-label">BulkSMSBD API Key</label>
                                        <input type="password" name="sms_api_key_bulksmsbd" class="shadcn-input" value="{{ $settings['sms_api_key_bulksmsbd'] ?? '' }}">
                                    </div>
                                    <div class="col-12 mb-4">
                                        <label class="shadcn-label">BulkSMSBD Sender ID</label>
                                        <input type="text" name="sms_sender_id_bulksmsbd" class="shadcn-input" value="{{ $settings['sms_sender_id_bulksmsbd'] ?? '' }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--shadcn-border); margin: 2rem 0;"></div>

                        <!-- Courier Settings -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-title">Courier Integration (Steadfast)</h4>
                                <div class="custom-control custom-switch mb-4">
                                    <input type="checkbox" class="custom-control-input" name="courier_enabled" value="1" id="courier_enabled" {{ !empty($settings['courier_enabled']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="courier_enabled">Enable Courier Updates</label>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label class="shadcn-label">API Key</label>
                                        <input type="password" name="courier_steadfast_api_key" class="shadcn-input" value="{{ $settings['courier_steadfast_api_key'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label class="shadcn-label">Secret Key</label>
                                        <input type="password" name="courier_steadfast_secret_key" class="shadcn-input" value="{{ $settings['courier_steadfast_secret_key'] ?? '' }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--shadcn-border); margin: 2rem 0;"></div>

                        <!-- Order Notifications Config -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-title">Order Notifications</h4>
                                <p class="text-gray-500 mb-4 text-sm">Configure automated messages sent when a new order is placed.</p>

                                <!-- Customer Notification -->
                                <div class="mb-6 p-4 bg-gray-50 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <h5 class="text-sm font-bold mb-3 uppercase tracking-wider text-gray-500">Customer Notification</h5>
                                    
                                    <div class="custom-control custom-switch mb-3">
                                        <input type="hidden" name="customer_notification_enabled" value="0">
                                        <input type="checkbox" class="custom-control-input" id="customer_notification_enabled" name="customer_notification_enabled" value="1" @if($settings['customer_notification_enabled'] ?? 0) checked @endif>
                                        <label class="custom-control-label" for="customer_notification_enabled">Notify Customer on New Order</label>
                                    </div>

                                    <div class="mb-4">
                                        <label class="shadcn-label">Customer Message Template</label>
                                        <textarea name="customer_order_msg" class="shadcn-textarea" rows="3" placeholder="Hello [name], your order #[order_code] of [amount] has been placed successfully.">{{ $settings['customer_order_msg'] ?? "Hello [name], thanks for your order #[order_code]. Total: [amount]. We will contact you soon." }}</textarea>
                                        <small class="text-muted d-block mt-1">Available placeholders: <code>[name], [order_code], [amount], [items]</code></small>
                                    </div>
                                </div>
                                
                                <!-- Admin Notification -->
                                <div class="mb-6 p-4 bg-gray-50 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <h5 class="text-sm font-bold mb-3 uppercase tracking-wider text-gray-500">Admin Notification</h5>

                                    <div class="custom-control custom-switch mb-3">
                                        <input type="hidden" name="admin_notification_enabled" value="0">
                                        <input type="checkbox" class="custom-control-input" id="admin_notification_enabled" name="admin_notification_enabled" value="1" @if($settings['admin_notification_enabled'] ?? 0) checked @endif>
                                        <label class="custom-control-label" for="admin_notification_enabled">Notify Admin on New Order</label>
                                    </div>

                                    <div class="mb-4">
                                        <label class="shadcn-label">Admin Phone Number</label>
                                        <input type="text" name="admin_phone" class="shadcn-input" value="{{ $settings['admin_phone'] ?? '' }}" placeholder="e.g. 88017XXXXXXXX">
                                    </div>

                                    <div class="mb-4">
                                        <label class="shadcn-label">Admin Message Template</label>
                                        <textarea name="admin_order_msg" class="shadcn-textarea" rows="3" placeholder="New Order #[order_code] from [name]. Amount: [amount].">{{ $settings['admin_order_msg'] ?? "New Order: #[order_code] by [name]. Amount: [amount]. Phone: [phone]." }}</textarea>
                                        <small class="text-muted d-block mt-1">Available placeholders: <code>[name], [phone], [order_code], [amount]</code></small>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--shadcn-border); margin: 2rem 0;"></div>

                        <!-- Order Status Notifications -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-title">Order Status Notifications</h4>
                                <p class="text-gray-500 mb-4 text-sm">Configure automated messages when order status changes.</p>

                                <div class="shadcn-card">
                                    <div class="shadcn-card-body">
                                        @php
                                            $statuses = [
                                                'confirmed' => 'Confirmed',
                                                'processed' => 'Processing',
                                                'on_delivery' => 'On Delivery',
                                                'delivered' => 'Delivered',
                                                'cancelled' => 'Cancelled'
                                            ];
                                        @endphp
                
                                        @foreach($statuses as $key => $label)
                                        <div class="mb-4 @if(!$loop->last) border-bottom pb-4 @endif">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="shadcn-label mb-0 fw-bold">{{ $label }} Message</label>
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="status_msg_enabled_{{ $key }}" name="status_msg_enabled_{{ $key }}" value="1" {{ isset($settings['status_msg_enabled_'.$key]) && $settings['status_msg_enabled_'.$key] == 1 ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="status_msg_enabled_{{ $key }}">Enable</label>
                                                </div>
                                            </div>
                                            <textarea name="status_msg_{{ $key }}" class="shadcn-textarea" rows="2" placeholder="Message when order is {{ strtolower($label) }}...">{{ $settings['status_msg_'.$key] ?? 'Your order [order_code] is now '.$label.'.' }}</textarea>
                                            <small class="text-muted d-block mt-1">Placeholders: <code>[name], [order_code], [amount], [items], [status]</code></small>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="shadcn-btn shadcn-btn-primary" style="height: 3rem; padding: 0 2rem; font-size: 1rem;">Save All Settings</button>
                        </div>
                        @else
                        <div class="mt-4 text-center">
                            <div class="p-4 bg-gray-50 border rounded text-muted">
                                <i class="las la-lock mb-2" style="font-size: 2rem;"></i>
                                <p class="mb-0">Please activate your <strong>BizBot License</strong> to configure settings and unlock features.</p>
                            </div>
                        </div>
                        @endif
                                <div class="mb-4">
                                    <label class="shadcn-label">API Key</label>
                                    <input type="password" name="api_key" class="shadcn-input" value="{{ $settings['api_key'] ?? '' }}" placeholder="Enter your WhatsApp API Key">
                                </div>
                                <div class="mb-4">
                                    <label class="shadcn-label">Channel GUID</label>
                                    <input type="text" name="guid" class="shadcn-input" value="{{ $settings['guid'] ?? '' }}" placeholder="Enter Channel GUID">
                                </div>
                                
                                <div class="test-connection-box">
                                    <label class="shadcn-label mb-2">Test Connection</label>
                                    <div class="d-flex">
                                        <input type="text" id="test_phone" class="shadcn-input" placeholder="Phone (e.g. 88017...)" style="border-top-right-radius: 0; border-bottom-right-radius: 0; border-right: none;">
                                        <button type="button" class="shadcn-btn shadcn-btn-primary" id="btn_test_conn" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">Send Test</button>
                                    </div>
                                    <small id="test_res" class="text-muted mt-2 d-block font-italic"></small>
                                </div>
                            </div>

                            <!-- SMS Settings -->
                            <div class="col-md-6 mb-6">
                                <h4 class="section-title">SMS Configuration</h4>
                                
                                <div class="custom-control custom-switch mb-4">
                                    <input type="checkbox" class="custom-control-input" name="sms_enabled" value="1" id="sms_enabled" {{ !empty($settings['sms_enabled']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="sms_enabled">Enable SMS Integration</label>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="shadcn-label">Provider</label>
                                    <select name="sms_provider" class="shadcn-select">
                                        <option value="bulksmsbd" {{ ($settings['sms_provider'] ?? '') == 'bulksmsbd' ? 'selected' : '' }}>BulkSMSBD</option>
                                        <option value="greenweb" {{ ($settings['sms_provider'] ?? '') == 'greenweb' ? 'selected' : '' }}>GreenWeb</option>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="shadcn-label">Messaging Mode</label>
                                    <select name="messaging_mode" class="shadcn-select">
                                        <option value="whatsapp_only" {{ ($settings['messaging_mode'] ?? '') == 'whatsapp_only' ? 'selected' : '' }}>WhatsApp Only</option>
                                        <option value="sms_only" {{ ($settings['messaging_mode'] ?? '') == 'sms_only' ? 'selected' : '' }}>SMS Only</option>
                                        <option value="whatsapp_sms_fallback" {{ ($settings['messaging_mode'] ?? '') == 'whatsapp_sms_fallback' ? 'selected' : '' }}>WhatsApp -> SMS Fallback</option>
                                        <option value="whatsapp_sms_both" {{ ($settings['messaging_mode'] ?? '') == 'whatsapp_sms_both' ? 'selected' : '' }}>Send Both</option>
                                    </select>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 mb-4">
                                        <label class="shadcn-label">BulkSMSBD API Key</label>
                                        <input type="password" name="sms_api_key_bulksmsbd" class="shadcn-input" value="{{ $settings['sms_api_key_bulksmsbd'] ?? '' }}">
                                    </div>
                                    <div class="col-12 mb-4">
                                        <label class="shadcn-label">BulkSMSBD Sender ID</label>
                                        <input type="text" name="sms_sender_id_bulksmsbd" class="shadcn-input" value="{{ $settings['sms_sender_id_bulksmsbd'] ?? '' }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--shadcn-border); margin: 2rem 0;"></div>

                        <!-- Courier Settings -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-title">Courier Integration (Steadfast)</h4>
                                <div class="custom-control custom-switch mb-4">
                                    <input type="checkbox" class="custom-control-input" name="courier_enabled" value="1" id="courier_enabled" {{ !empty($settings['courier_enabled']) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="courier_enabled">Enable Courier Updates</label>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label class="shadcn-label">API Key</label>
                                        <input type="password" name="courier_steadfast_api_key" class="shadcn-input" value="{{ $settings['courier_steadfast_api_key'] ?? '' }}">
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label class="shadcn-label">Secret Key</label>
                                        <input type="password" name="courier_steadfast_secret_key" class="shadcn-input" value="{{ $settings['courier_steadfast_secret_key'] ?? '' }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--shadcn-border); margin: 2rem 0;"></div>

                        <!-- Order Notifications Config -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-title">Order Notifications</h4>
                                <p class="text-gray-500 mb-4 text-sm">Configure automated messages sent when a new order is placed.</p>

                                <!-- Customer Notification -->
                                <div class="mb-6 p-4 bg-gray-50 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <h5 class="text-sm font-bold mb-3 uppercase tracking-wider text-gray-500">Customer Notification</h5>
                                    
                                    <div class="custom-control custom-switch mb-3">
                                        <input type="hidden" name="customer_notification_enabled" value="0">
                                        <input type="checkbox" class="custom-control-input" id="customer_notification_enabled" name="customer_notification_enabled" value="1" @if($settings['customer_notification_enabled'] ?? 0) checked @endif>
                                        <label class="custom-control-label" for="customer_notification_enabled">Notify Customer on New Order</label>
                                    </div>

                                    <div class="mb-4">
                                        <label class="shadcn-label">Customer Message Template</label>
                                        <textarea name="customer_order_msg" class="shadcn-textarea" rows="3" placeholder="Hello [name], your order #[order_code] of [amount] has been placed successfully.">{{ $settings['customer_order_msg'] ?? "Hello [name], thanks for your order #[order_code]. Total: [amount]. We will contact you soon." }}</textarea>
                                        <small class="text-muted d-block mt-1">Available placeholders: <code>[name], [order_code], [amount], [items]</code></small>
                                    </div>
                                </div>
                                
                                <!-- Admin Notification -->
                                <div class="mb-6 p-4 bg-gray-50 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                    <h5 class="text-sm font-bold mb-3 uppercase tracking-wider text-gray-500">Admin Notification</h5>

                                    <div class="custom-control custom-switch mb-3">
                                        <input type="hidden" name="admin_notification_enabled" value="0">
                                        <input type="checkbox" class="custom-control-input" id="admin_notification_enabled" name="admin_notification_enabled" value="1" @if($settings['admin_notification_enabled'] ?? 0) checked @endif>
                                        <label class="custom-control-label" for="admin_notification_enabled">Notify Admin on New Order</label>
                                    </div>

                                    <div class="mb-4">
                                        <label class="shadcn-label">Admin Phone Number</label>
                                        <input type="text" name="admin_phone" class="shadcn-input" value="{{ $settings['admin_phone'] ?? '' }}" placeholder="e.g. 88017XXXXXXXX">
                                    </div>

                                    <div class="mb-4">
                                        <label class="shadcn-label">Admin Message Template</label>
                                        <textarea name="admin_order_msg" class="shadcn-textarea" rows="3" placeholder="New Order #[order_code] from [name]. Amount: [amount].">{{ $settings['admin_order_msg'] ?? "New Order: #[order_code] by [name]. Amount: [amount]. Phone: [phone]." }}</textarea>
                                        <small class="text-muted d-block mt-1">Available placeholders: <code>[name], [phone], [order_code], [amount]</code></small>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div style="border-top: 1px solid var(--shadcn-border); margin: 2rem 0;"></div>

                        <!-- Order Status Notifications -->
                        <div class="row">
                            <div class="col-12">
                                <h4 class="section-title">Order Status Notifications</h4>
                                <p class="text-gray-500 mb-4 text-sm">Configure automated messages when order status changes.</p>

                                <div class="shadcn-card">
                                    <div class="shadcn-card-body">
                                        @php
                                            $statuses = [
                                                'confirmed' => 'Confirmed',
                                                'processed' => 'Processing',
                                                'on_delivery' => 'On Delivery',
                                                'delivered' => 'Delivered',
                                                'cancelled' => 'Cancelled'
                                            ];
                                        @endphp
                
                                        @foreach($statuses as $key => $label)
                                        <div class="mb-4 @if(!$loop->last) border-bottom pb-4 @endif">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="shadcn-label mb-0 fw-bold">{{ $label }} Message</label>
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="status_msg_enabled_{{ $key }}" name="status_msg_enabled_{{ $key }}" value="1" {{ isset($settings['status_msg_enabled_'.$key]) && $settings['status_msg_enabled_'.$key] == 1 ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="status_msg_enabled_{{ $key }}">Enable</label>
                                                </div>
                                            </div>
                                            <textarea name="status_msg_{{ $key }}" class="shadcn-textarea" rows="2" placeholder="Message when order is {{ strtolower($label) }}...">{{ $settings['status_msg_'.$key] ?? 'Your order [order_code] is now '.$label.'.' }}</textarea>
                                            <small class="text-muted d-block mt-1">Placeholders: <code>[name], [order_code], [amount], [items], [status]</code></small>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="shadcn-btn shadcn-btn-primary" style="height: 3rem; padding: 0 2rem; font-size: 1rem;">Save All Settings</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Basic Test Script
    document.getElementById('btn_test_conn').addEventListener('click', function() {
        let phone = document.getElementById('test_phone').value;
        let apiKey = document.querySelector('input[name="api_key"]').value;
        let guid = document.querySelector('input[name="guid"]').value;
        
        if(!phone) return alert("Enter phone");

        let btn = this;
        btn.disabled = true;
        btn.innerText = "Sending...";

        fetch("{{ route('bizbot.test_connection') }}?phone="+phone+"&api_key="+apiKey+"&guid="+guid)
        .then(r => r.json())
        .then(d => {
            let resBox = document.getElementById('test_res');
            if (d.ok) {
                resBox.innerText = "Message sent successfully!";
                resBox.classList.remove('text-muted', 'text-danger');
                resBox.classList.add('text-success');
            } else {
                resBox.innerText = "Failed to send message. " + (d.message || JSON.stringify(d));
                resBox.classList.remove('text-muted', 'text-success');
                resBox.classList.add('text-danger');
            }
            btn.disabled = false;
            btn.innerText = "Send Test";
        })
        .catch(err => {
            let resBox = document.getElementById('test_res');
            resBox.innerText = "Error: " + err.message;
            resBox.classList.remove('text-muted', 'text-success');
            resBox.classList.add('text-danger');
            btn.disabled = false;
            btn.innerText = "Send Test";
        });
    });
});
</script>
@endsection

@extends('backend.layouts.app')

@section('content')
@include('bizbot::partials.license_overlay')
<div class="row">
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
    .shadcn-input { height: 2.5rem; }
    .shadcn-select { height: 2.5rem; }
    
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

    /* Progress & Logs */
    .progress-box {
        background-color: var(--shadcn-muted);
        border: 1px solid var(--shadcn-border);
        border-radius: var(--shadcn-radius);
        padding: 1.5rem;
    }
    .shadcn-progress-bar {
        background-color: #e2e8f0;
        border-radius: 9999px;
        height: 0.75rem;
        overflow: hidden;
        margin-bottom: 1rem;
    }
    .shadcn-progress-value {
        background-color: var(--shadcn-primary);
        height: 100%;
        transition: width 0.3s ease;
    }
    .log-box {
        height: 300px;
        overflow-y: auto;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 0.75rem;
        background-color: #1e293b; 
        color: #f8fafc;
        padding: 1rem;
        border-radius: 0.375rem;
        border: 1px solid var(--shadcn-border);
    }
    .mb-6 { margin-bottom: 1.5rem; }
</style>

<div class="container-fluid shadcn-container">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="shadcn-card">
                <div class="shadcn-card-header">
                    <h3 class="shadcn-card-title">BizBot Bulk Sender</h3>
                </div>
                <div class="shadcn-card-body">
                    <div class="row">
                        <div class="col-md-5 mb-4">
                            <form id="bulk-init-form">
                                <div class="mb-4">
                                    <label class="shadcn-label">Filter Type</label>
                                    <select name="filter_type" class="shadcn-select" id="filter_type">
                                        <option value="manual">Manual Input</option>
                                        <option value="all_customers">All Customers</option>
                                        {{-- <option value="product_customers">By Product</option> --}}
                                    </select>
                                </div>
                                
                                <div class="mb-4" id="manual_input_wrapper">
                                    <label class="shadcn-label">Phone Numbers (One per line)</label>
                                    <textarea name="manual_numbers" class="shadcn-textarea" rows="5" placeholder="88017XXXXXXXX&#10;88018XXXXXXXX"></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="shadcn-label">Channel</label>
                                    <select name="bulk_channel" class="shadcn-select">
                                        <option value="whatsapp_only">WhatsApp Only</option>
                                        <option value="sms_only">SMS Only</option>
                                        <option value="whatsapp_sms_fallback">WhatsApp -> SMS Fallback</option>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label class="shadcn-label">Delay (Seconds)</label>
                                    <input type="number" name="delay" class="shadcn-input" value="5" min="0" placeholder="e.g. 5">
                                    <small class="text-muted">Wait time between messages to avoid spam blocking.</small>
                                </div>

                                <div class="mb-4">
                                    <label class="shadcn-label">Message</label>
                                    <textarea name="message" class="shadcn-textarea" rows="4" placeholder="Hello [phone], ..."></textarea>
                                </div>

                                <button type="submit" class="shadcn-btn shadcn-btn-primary w-100" id="btn-init">Start Campaign</button>
                            </form>
                        </div>

                        <div class="col-md-7">
                            <div id="progress-area" style="display:none;" class="progress-box h-100">
                                <h4 class="shadcn-card-title mb-4" style="font-size: 1.25rem;">Campaign Progress</h4>
                                
                                <div class="shadcn-progress-bar">
                                    <div class="shadcn-progress-value" id="progress-bar" style="width: 0%;"></div>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-4 text-sm font-weight-bold">
                                    <div class="p-3 bg-white rounded border flex-fill mr-2 text-center">
                                        <div class="text-muted small">Total</div>
                                        <div id="stat-total" class="h5 mb-0">0</div>
                                    </div>
                                    <div class="p-3 bg-white rounded border flex-fill mr-2 text-center">
                                        <div class="text-muted small">Sent</div>
                                        <div id="stat-sent" class="h5 mb-0 text-success">0</div>
                                    </div>
                                    <div class="p-3 bg-white rounded border flex-fill text-center">
                                        <div class="text-muted small">Failed</div>
                                        <div id="stat-failed" class="h5 mb-0 text-danger">0</div>
                                    </div>
                                </div>
                                
                                <div id="logs" class="log-box">
                                    <!-- Logs will appear here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let offset = 0;
    
    document.getElementById('bulk-init-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        let formData = new FormData(this);
        let btn = document.getElementById('btn-init');
        btn.disabled = true;
        btn.innerText = "Initializing...";

        fetch("{{ route('bizbot.bulk.init') }}", {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                document.getElementById('progress-area').style.display = 'block';
                document.getElementById('stat-total').innerText = res.data.total;
                offset = 0;
                processBatch();
            } else {
                alert(res.message);
                btn.disabled = false;
                btn.innerText = "Start Campaign";
            }
        });
    });

    function processBatch() {
        console.log("Processing batch offset: " + offset);
        fetch("{{ route('bizbot.bulk.process') }}?offset=" + offset, {
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
        })
        .then(r => r.json())
        .then(res => {
            if(res.success && res.data) {
                // Update UI
                let d = res.data;
                offset = d.next_offset;
                
                document.getElementById('stat-sent').innerText = d.sent_count;
                document.getElementById('stat-failed').innerText = d.failed_count;
                
                let pct = Math.round((offset / d.total) * 100);
                if(pct > 100) pct = 100;
                document.getElementById('progress-bar').style.width = pct + '%';
                // Remove text inside progress bar for cleaner look

                let logsDiv = document.getElementById('logs');
                d.logs.forEach(l => {
                    let p = document.createElement('div');
                    p.style.marginBottom = '2px';
                    p.innerText = "> " + l;
                    logsDiv.appendChild(p);
                });
                logsDiv.scrollTop = logsDiv.scrollHeight;

                if(!d.is_complete) {
                    processBatch();
                } else {
                    document.getElementById('btn-init').disabled = false;
                    document.getElementById('btn-init').innerText = "Start Campaign";
                    alert("Campaign Completed!");
                }
            } else {
                alert("Error processing batch: " + res.message);
            }
        });
    }
});
</script>
@endsection


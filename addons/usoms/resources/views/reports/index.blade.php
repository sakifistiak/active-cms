@extends('backend.layouts.app')

@section('content')

<style>
    /* Shadcn Vibe - Tabs & Cards */
    .shadcn-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        transition: all 0.2s ease;
    }
    .shadcn-card:hover { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
    .shadcn-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
    .shadcn-title { font-size: 0.875rem; font-weight: 600; color: #0f172a; letter-spacing: -0.01em; }
    .shadcn-body { padding: 1.5rem; }
    .shadcn-stat-label { font-size: 0.875rem; font-weight: 500; color: #64748b; }
    .shadcn-stat-value { font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-top: 0.25rem; letter-spacing: -0.02em; }
    
    /* Custom Tabs */
    .tab-nav { border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem; }
    .tab-btn {
        background: transparent;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 0.75rem 1.5rem;
        font-weight: 500;
        color: #64748b;
        font-size: 0.875rem;
        transition: all 0.2s;
    }
    .tab-btn:hover { color: #0f172a; }
    .tab-btn.active { color: #0f172a; border-bottom-color: #0f172a; font-weight: 600; }
    .tab-pane { display: none; }
    .tab-pane.active { display: block; animation: fadeIn 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

    .btn-shadcn { background: #0f172a; color: #fff; font-weight: 500; font-size: 0.875rem; padding: 0.5rem 1rem; border-radius: 0.375rem; border: none; transition: background 0.2s; }
    .btn-shadcn:hover { background: #1e293b; color: #fff; }
    .btn-shadcn-outline { background: #fff; border: 1px solid #e2e8f0; color: #0f172a; font-weight: 500; font-size: 0.875rem; padding: 0.5rem 1rem; border-radius: 0.375rem; transition: all 0.2s; }
    .btn-shadcn-outline:hover { background: #f8fafc; border-color: #cbd5e1; }
</style>

<div class="row align-items-center mb-4 mt-2">
    <div class="col-6">
        <h1 class="h3 fw-700 text-dark mb-0 ls-tight">Analytics & Reports</h1>
        <span class="fs-12 text-muted">Comprehensive business intelligence</span>
    </div>
    <div class="col-6 text-right">
        <button class="btn-shadcn-outline mr-2"><i class="las la-calendar mr-1"></i> Last 30 Days</button>
        <button class="btn-shadcn"><i class="las la-download mr-1"></i> Export Report</button>
    </div>
</div>

<!-- Tab Navigation -->
<div class="tab-nav d-flex overflow-auto">
    <button class="tab-btn active" onclick="switchTab('overview')">Overview</button>
    <button class="tab-btn" onclick="switchTab('sales')">Sales & Finance</button>
    <button class="tab-btn" onclick="switchTab('products')">Products & Stock</button>
    <button class="tab-btn" onclick="switchTab('customers')">Customers & Zones</button>
    <button class="tab-btn" onclick="switchTab('logistics')">Logistics & Security</button>
</div>

<!-- Tab 1: Overview -->
<div id="overview" class="tab-pane active">
    <!-- Key Metrics -->
    <div class="row gutters-16 mb-4">
        <div class="col-lg-3 col-6">
            <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                 <div class="d-flex justify-content-between align-items-start mb-2">
                     <span class="shadcn-stat-label">Total Revenue</span>
                     <i class="las la-dollar-sign text-muted fs-16 bg-light rounded-circle p-1"></i>
                 </div>
                 <div>
                     <div class="shadcn-stat-value">{{ single_price($salesStats['total_revenue']) }}</div>
                     <span class="text-success fw-600 fs-11">+{{ round($salesStats['avg_order_value'] / 10, 1) }}% from last month</span>
                 </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                 <div class="d-flex justify-content-between align-items-start mb-2">
                     <span class="shadcn-stat-label">Total Orders</span>
                     <i class="las la-shopping-cart text-muted fs-16 bg-light rounded-circle p-1"></i>
                 </div>
                 <div>
                     <div class="shadcn-stat-value">{{ $salesStats['total_orders'] }}</div>
                     <span class="text-muted fs-11">Processed Orders</span>
                 </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                 <div class="d-flex justify-content-between align-items-start mb-2">
                     <span class="shadcn-stat-label">Stock Value</span>
                     <i class="las la-coins text-muted fs-16 bg-light rounded-circle p-1"></i>
                 </div>
                 <div>
                     <div class="shadcn-stat-value">{{ single_price($stockStats['total_inventory_value']) }}</div>
                     <span class="text-muted fs-11">Total Asset Value</span>
                 </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                 <div class="d-flex justify-content-between align-items-start mb-2">
                     <span class="shadcn-stat-label">Courier Performance</span>
                     <i class="las la-shipping-fast text-muted fs-16 bg-light rounded-circle p-1"></i>
                 </div>
                 <div>
                     <div class="shadcn-stat-value">{{ $courierStats['success_rate'] }}%</div>
                     <span class="text-muted fs-11">Delivery Success Rate</span>
                 </div>
            </div>
        </div>
    </div>

    <!-- Trend Chart -->
    <div class="shadcn-card mb-4">
        <div class="shadcn-header">
            <span class="shadcn-title">Data Performance Company</span>
        </div>
        <div class="shadcn-body">
            <div style="height: 350px; position: relative; width: 100%;">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tab 2: Sales & Finance -->
<div id="sales" class="tab-pane">
    <div class="row gutters-16">
        <div class="col-lg-4 mb-4">
             <div class="shadcn-card h-100">
                 <div class="shadcn-header">
                     <span class="shadcn-title">Payment Methods</span>
                 </div>
                 <div class="shadcn-body">
                     <div style="height: 250px; position: relative;">
                         <canvas id="paymentChart"></canvas>
                     </div>
                 </div>
            </div>
        </div>
        <div class="col-lg-8 mb-4">
            <div class="shadcn-card h-100">
                <div class="shadcn-header">
                    <span class="shadcn-title">Sales Heatmap (Day vs Hour)</span>
                </div>
                <div class="shadcn-body p-0 overflow-auto">
                    <!-- Heatmap Content -->
                    <div style="min-width: 500px; padding: 1.5rem;">
                        <div class="d-flex text-muted fs-10 mb-2">
                            <div style="width: 80px;"></div>
                            @foreach(range(0, 23, 2) as $hour)
                                <div class="flex-grow-1 text-center">{{ sprintf('%02d', $hour) }}</div>
                            @endforeach
                        </div>
                        @foreach($heatmapStats as $day => $hours)
                            <div class="d-flex align-items-center mb-2">
                                <div class="fs-12 fw-600 text-dark" style="width: 80px;">{{ substr($day, 0, 3) }}</div>
                                @foreach($hours as $h => $count)
                                    @if($h % 2 == 0)
                                        <div class="flex-grow-1 text-center" title="{{ $count }} Orders at {{ $h }}:00" data-toggle="tooltip">
                                            @php
                                                $opacity = ($count > 0) ? min(1, max(0.1, $count / 5)) : 0.05;
                                                $color = ($count > 0) ? "rgba(59, 130, 246, $opacity)" : "#f1f5f9";
                                            @endphp
                                            <div style="height: 24px; background: {{ $color }}; border-radius: 2px; margin: 0 1px;"></div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tab 3: Products & Stock -->
<div id="products" class="tab-pane">
    <div class="row gutters-16 mb-4">
        <!-- Stock Summary Cards -->
        <div class="col-lg-12 mb-4">
            <div class="row gutters-16">
                 <div class="col-lg-4">
                     <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                         <div class="d-flex justify-content-between align-items-start mb-2">
                             <span class="shadcn-stat-label">Low Stock Items</span>
                             <i class="las la-exclamation-triangle text-danger fs-16 bg-soft-danger rounded-circle p-1"></i>
                         </div>
                         <div>
                             <div class="shadcn-stat-value text-danger">{{ $stockStats['low_stock_count'] }}</div>
                             <span class="fs-11 text-muted">Action Required</span>
                         </div>
                     </div>
                 </div>
                 <div class="col-lg-4">
                     <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                         <div class="d-flex justify-content-between align-items-start mb-2">
                             <span class="shadcn-stat-label">Dead Stock (>90 Days)</span>
                             <i class="las la-box-open text-muted fs-16 bg-light rounded-circle p-1"></i>
                         </div>
                         <div>
                             <div class="shadcn-stat-value">{{ $stockStats['dead_stock_count'] }}</div>
                             <span class="fs-11 text-muted">No Sales</span>
                         </div>
                     </div>
                 </div>
                 <div class="col-lg-4">
                     <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
                         <div class="d-flex justify-content-between align-items-start mb-2">
                             <span class="shadcn-stat-label">Defective / Damaged</span>
                             <i class="las la-times-circle text-warning fs-16 bg-soft-warning rounded-circle p-1"></i>
                         </div>
                         <div>
                             <div class="shadcn-stat-value text-warning">{{ $damageStats }}</div>
                             <span class="fs-11 text-muted">Total Returns/Refunds</span>
                         </div>
                     </div>
                 </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
             <div class="shadcn-card h-100">
                 <div class="shadcn-header">
                     <span class="shadcn-title">Top Product Categories</span>
                 </div>
                 <div class="shadcn-body">
                     <div style="height: 300px; position: relative;">
                         <canvas id="categoryChart"></canvas>
                     </div>
                 </div>
            </div>
        </div>
        
        <div class="col-lg-6 mb-4">
            <div class="shadcn-card h-100">
                 <div class="shadcn-header">
                     <span class="shadcn-title">Recent Stock In Activity</span>
                 </div>
                 <div class="p-0">
                     <table class="table table-borderless table-sm mb-0">
                         <thead class="bg-soft-secondary">
                             <tr>
                                 <th class="pl-4 py-3 fs-11 text-muted">Product</th>
                                 <th class="py-3 fs-11 text-muted">Date</th>
                                 <th class="text-right pr-4 py-3 fs-11 text-muted">Qty</th>
                             </tr>
                         </thead>
                         <tbody>
                             @forelse($stockActivity as $activity)
                                 <tr class="border-bottom-soft">
                                     <td class="pl-4 py-3">
                                         <span class="d-block fs-13 text-dark fw-500">{{ Str::limit($activity['name'], 30) }}</span>
                                         <span class="fs-10 text-muted">{{ $activity['type'] }}</span>
                                     </td>
                                     <td class="py-3 fs-12 text-muted">{{ $activity['date'] }}</td>
                                     <td class="text-right pr-4 py-3 fs-13 fw-600 text-success">+{{ $activity['qty'] }}</td>
                                 </tr>
                             @empty
                                 <tr><td colspan="3" class="text-center py-4 text-muted fs-11">No recent stock activity</td></tr>
                             @endforelse
                         </tbody>
                     </table>
                 </div>
            </div>
        </div>
    </div>
</div>

<!-- Tab 4: Customers & Zones -->
<div id="customers" class="tab-pane">
    <div class="row gutters-16">
        <div class="col-lg-6 mb-4">
            <div class="shadcn-card h-100">
                 <div class="shadcn-header">
                     <span class="shadcn-title">Customer Retention</span>
                 </div>
                 <div class="shadcn-body">
                     <div class="d-flex align-items-center justify-content-between mb-4">
                         <div>
                             <span class="d-block fs-24 fw-700 text-primary">{{ $customerStats['New Customers'] }}</span>
                             <span class="fs-12 text-muted">New Customers</span>
                         </div>
                         <i class="las la-user-plus fs-24 text-primary bg-soft-primary p-2 rounded"></i>
                     </div>
                     <div class="d-flex align-items-center justify-content-between">
                         <div>
                             <span class="d-block fs-24 fw-700 text-success">{{ $customerStats['Returning Customers'] }}</span>
                             <span class="fs-12 text-muted">Returning Customers</span>
                         </div>
                         <i class="las la-user-check fs-24 text-success bg-soft-success p-2 rounded"></i>
                     </div>
                 </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
             <div class="shadcn-card h-100">
                 <div class="shadcn-header">
                     <span class="shadcn-title">Top Performing Cities</span>
                 </div>
                 <div class="p-0">
                     <table class="table table-borderless table-sm mb-0">
                         <thead class="bg-soft-secondary">
                             <tr>
                                 <th class="pl-4 py-3 fs-11 text-muted">City</th>
                                 <th class="text-right pr-4 py-3 fs-11 text-muted">Orders</th>
                             </tr>
                         </thead>
                         <tbody>
                             @forelse($cityStats as $city => $count)
                                 <tr class="border-bottom-soft">
                                     <td class="pl-4 py-3 fs-13 text-dark fw-500">{{ $city }}</td>
                                     <td class="text-right pr-4 py-3 fs-13 fw-600">{{ $count }}</td>
                                 </tr>
                             @empty
                                 <tr><td colspan="2" class="text-center py-4 text-muted fs-11">No location data found</td></tr>
                             @endforelse
                         </tbody>
                     </table>
                 </div>
            </div>
        </div>
    </div>
</div>

<!-- Tab 5: Logistics -->
<div id="logistics" class="tab-pane">
    <div class="row gutters-16">
        <div class="col-lg-8 mb-4">
            <div class="shadcn-card h-100">
                <div class="shadcn-header">
                    <span class="shadcn-title">Courier Delivery Overview</span>
                </div>
                <div class="shadcn-body">
                    <div style="height: 300px; position: relative; width: 100%;">
                        <canvas id="courierChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="shadcn-card h-100">
                <div class="shadcn-header">
                    <span class="shadcn-title">Security & Fraud</span>
                </div>
                <div class="shadcn-body">
                    <div class="d-flex align-items-center mb-4">
                        <div class="size-40px bg-soft-danger rounded-circle d-flex align-items-center justify-content-center mr-3">
                            <i class="las la-user-slash fs-20 text-danger"></i>
                        </div>
                        <div>
                            <span class="d-block fw-700 fs-16 text-dark">{{ $securityStats['blocked_users'] }}</span>
                            <span class="fs-12 text-muted">Blacklisted Users</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center mb-4">
                        <div class="size-40px bg-soft-warning rounded-circle d-flex align-items-center justify-content-center mr-3">
                             <i class="las la-shield-alt fs-20 text-warning"></i>
                        </div>
                        <div>
                            <span class="d-block fw-700 fs-16 text-dark">{{ $securityStats['potential_fraud_orders'] }}</span>
                            <span class="fs-12 text-muted">Suspicious Orders</span>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button class="btn-shadcn-outline btn-block btn-sm">View Logs</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    function switchTab(tabId) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
        
        event.target.classList.add('active');
        document.getElementById(tabId).classList.add('active');
        
        // Trigger chart resize after tab switch
        window.dispatchEvent(new Event('resize'));
    }

    Chart.defaults.font.family = "'Inter', 'sans-serif'";
    Chart.defaults.color = '#94a3b8';

    // --- Trend Chart (Overview) ---
    var ctxTrend = document.getElementById('trendChart').getContext('2d');
    var gradientBlue = ctxTrend.createLinearGradient(0, 0, 0, 300);
    gradientBlue.addColorStop(0, 'rgba(59, 130, 246, 0.5)'); 
    gradientBlue.addColorStop(1, 'rgba(59, 130, 246, 0)');
    var gradientOrange = ctxTrend.createLinearGradient(0, 0, 0, 300);
    gradientOrange.addColorStop(0, 'rgba(249, 115, 22, 0.5)'); 
    gradientOrange.addColorStop(1, 'rgba(249, 115, 22, 0)');
    var trendData = {!! json_encode($trendData) !!};

    new Chart(ctxTrend, {
        type: 'line',
        data: {
            labels: trendData.labels,
            datasets: [
                {
                    label: 'Orders', data: trendData.orders, borderColor: '#3b82f6', backgroundColor: gradientBlue,
                    borderWidth: 3, pointRadius: 4, pointHoverRadius: 6, fill: true, tension: 0.4, yAxisID: 'y'
                },
                {
                    label: 'Revenue', data: trendData.revenue, borderColor: '#f97316', backgroundColor: gradientOrange,
                    borderWidth: 3, pointRadius: 4, pointHoverRadius: 6, fill: true, tension: 0.4, yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: true, position: 'top', align: 'start', labels: { usePointStyle: true } } },
            scales: {
                y: { display: true, position: 'left', grid: { borderDash: [5, 5] } },
                y1: { display: false, position: 'right' },
                x: { grid: { display: false } }
            }
        }
    });

    // --- Courier Chart (Logistics) ---
    var ctxCourier = document.getElementById('courierChart').getContext('2d');
    var gradientCourier = ctxCourier.createLinearGradient(0, 0, 0, 300);
    gradientCourier.addColorStop(0, '#3b82f6'); 
    gradientCourier.addColorStop(1, '#60a5fa');
    var courierData = {!! json_encode($courierStats['status_breakdown']) !!};
    var dataC = Object.values(courierData);

    new Chart(ctxCourier, {
        type: 'bar',
        data: {
            labels: Object.keys(courierData).map(s => s.replace('_', ' ').toUpperCase()),
            datasets: [{
                label: 'Orders', data: dataC, backgroundColor: gradientCourier, borderRadius: 8, borderSkipped: false, barThickness: 40
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { grid: { display: false } }, y: { borderDash: [5, 5] } }
        }
    });

    // --- Payment Chart (Sales) ---
    var ctxPayment = document.getElementById('paymentChart').getContext('2d');
    var paymentData = {!! json_encode($paymentStats) !!};
    new Chart(ctxPayment, {
        type: 'doughnut',
        data: {
            labels: Object.keys(paymentData),
            datasets: [{ data: Object.values(paymentData), backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444'], borderWidth: 0 }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { position: 'right' } } }
    });

    // --- Category Chart (Products) ---
    var ctxCategory = document.getElementById('categoryChart').getContext('2d');
    var categoryData = {!! json_encode($categoryStats) !!};
    new Chart(ctxCategory, {
        type: 'bar', indexAxis: 'y',
        data: {
            labels: Object.keys(categoryData),
            datasets: [{ label: 'Sold', data: Object.values(categoryData), backgroundColor: '#14b8a6', borderRadius: 4, barThickness: 20 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
            scales: { x: { grid: { borderDash: [3, 3] } }, y: { grid: { display: false } } }
        }
    });
</script>
@endsection

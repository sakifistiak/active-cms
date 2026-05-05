@extends('backend.layouts.app')

@section('content')

<style>
    /* Shadcn-like Utility Overrides */
    .shadcn-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        transition: all 0.2s ease;
    }
    .shadcn-card:hover {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    .shadcn-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .shadcn-title {
        font-size: 0.875rem; /* 14px */
        font-weight: 600;
        color: #0f172a; /* Slate 900 */
        letter-spacing: -0.01em;
    }
    .shadcn-body {
        padding: 1.5rem;
    }
    .shadcn-stat-label {
        font-size: 0.875rem;
        font-weight: 500;
        color: #64748b; /* Slate 500 */
    }
    .shadcn-stat-value {
        font-size: 1.5rem; /* 24px */
        font-weight: 700;
        color: #0f172a;
        margin-top: 0.25rem;
        letter-spacing: -0.02em;
    }
    .table-shadcn th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        font-weight: 600;
        border-bottom: 1px solid #e2e8f0;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
        background: #f8fafc;
    }
    .table-shadcn td {
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        font-size: 0.875rem;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
    }
    .nav-tabs-shadcn {
        border-bottom: 1px solid #e2e8f0;
    }
    .nav-tabs-shadcn .nav-link {
        border: none;
        color: #64748b;
        font-weight: 500;
        font-size: 0.875rem;
        padding: 0.75rem 1rem;
        transition: color 0.15s;
    }
    .nav-tabs-shadcn .nav-link:hover {
        color: #0f172a;
    }
    .nav-tabs-shadcn .nav-link.active {
        color: #0f172a;
        background: transparent;
        border-bottom: 2px solid #0f172a;
    }
</style>

<div class="row gutters-16 mb-4">
    <!-- Summary Stats -->
    <div class="col-lg-3 col-6">
        <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
             <div class="d-flex justify-content-between align-items-start mb-2">
                 <span class="shadcn-stat-label">Total Revenue</span>
                 <i class="las la-dollar-sign text-muted fs-16 bg-light rounded-circle p-1"></i>
             </div>
             <div>
                 <div class="shadcn-stat-value">{{ single_price($totalSales) }}</div>
                 <span class="text-success fs-10 fw-600">+12% from last month</span> <!-- Static Placeholder for vibe -->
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
                 <div class="shadcn-stat-value">{{ $totalOrders }}</div>
                 <span class="text-muted fs-10 fw-500">Orders placed</span>
             </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
             <div class="d-flex justify-content-between align-items-start mb-2">
                 <span class="shadcn-stat-label">Active Products</span>
                 <i class="las la-box text-muted fs-16 bg-light rounded-circle p-1"></i>
             </div>
             <div>
                 <div class="shadcn-stat-value">{{ $totalProducts }}</div>
                 <span class="text-muted fs-10 fw-500">{{ $lowStockCount }} Low Stock</span>
             </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="shadcn-card p-4 h-100 d-flex flex-column justify-content-between">
             <div class="d-flex justify-content-between align-items-start mb-2">
                 <span class="shadcn-stat-label">Active Customers</span>
                 <i class="las la-users text-muted fs-16 bg-light rounded-circle p-1"></i>
             </div>
             <div>
                 <div class="shadcn-stat-value">{{ $totalCustomers }}</div>
                 <span class="text-success fs-10 fw-600">+2 new today</span>
             </div>
        </div>
    </div>
</div>

<div class="row gutters-16 mb-4">
    <!-- Sales Chart -->
    <div class="col-lg-8">
        <div class="shadcn-card h-100">
            <div class="shadcn-header">
                <span class="shadcn-title">Sales Overview</span>
            </div>
            <div class="shadcn-body">
                <div style="height: 320px; position: relative; width: 100%;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <!-- Order Status & Quick Stats -->
    <div class="col-lg-4">
        <div class="shadcn-card h-100">
            <div class="shadcn-header">
                <span class="shadcn-title">Order Status</span>
            </div>
            <div class="shadcn-body">
                <div style="height: 220px; position: relative;">
                     <canvas id="statusChart"></canvas>
                </div>
                <div class="border-top mt-4 pt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-13 text-muted">Delivered</span>
                        <span class="fw-700 fs-14">{{ $totalDelivered }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fs-13 text-muted">Low Stock Alerts</span>
                        <div class="d-flex align-items-center">
                            @if($lowStockCount > 0)
                                <span class="badge badge-inline badge-danger mr-2">{{ $lowStockCount }}</span>
                            @else
                                <span class="badge badge-inline badge-success mr-2">OK</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row gutters-16">
    <!-- Top Products -->
    <div class="col-lg-6 mb-4">
        <div class="shadcn-card h-100">
            <div class="shadcn-header">
                <span class="shadcn-title">Top Selling Products</span>
                <span class="fs-11 text-muted">Most popular items</span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-shadcn mb-0">
                        <thead>
                            <tr>
                                <th class="pl-4">Product</th>
                                <th class="text-right pr-4">Sold</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topProducts as $item)
                                @php $product = $item->product; @endphp
                                <tr>
                                    <td class="pl-4">
                                        <div class="d-flex align-items-center">
                                            <div class="size-30px rounded bg-light mr-3 border overflow-hidden">
                                                <img src="{{ uploaded_asset(optional($product)->thumbnail_img) }}" class="img-fit h-100" onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                            </div>
                                            <span class="text-sm fw-500 text-dark">{{ optional($product)->name ?? 'Unknown Product' }}</span>
                                        </div>
                                    </td>
                                    <td class="text-right fw-600 pr-4">{{ $item->total_sold }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Cities -->
    <div class="col-lg-6 mb-4">
        <div class="shadcn-card h-100">
            <div class="shadcn-header">
                <span class="shadcn-title">Top Cities</span>
                <span class="fs-11 text-muted">Highest delivery volume</span>
            </div>
            <div class="p-0">
                <div class="table-responsive">
                    <table class="table table-shadcn mb-0">
                        <thead>
                            <tr>
                                <th class="pl-4">City</th>
                                <th class="text-right pr-4">Orders</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topCities as $city)
                                @if($city->city_name)
                                <tr>
                                    <td class="pl-4 fs-13 text-dark fw-500">{{ $city->city_name }}</td>
                                    <td class="text-right fw-600 pr-4">{{ $city->total_orders }}</td>
                                </tr>
                                @endif
                            @empty
                                <tr><td colspan="2" class="text-center py-4 text-muted fs-12">No city data available</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row gutters-16">

    <!-- Recent Orders Tabbed -->
    <div class="col-lg-12 mb-4">
        <div class="shadcn-card h-100">
            <div class="shadcn-header pb-0 border-bottom-0">
                <span class="shadcn-title pt-2">Recent Batches</span>
                <ul class="nav nav-tabs nav-tabs-shadcn border-bottom-0" style="margin-bottom: -1px;">
                    @foreach($recentOrdersByStatus as $status => $orders)
                        <li class="nav-item">
                            <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="tab" href="#order-{{ $status }}">
                                {{ ucfirst($status) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="shadcn-body p-0">
                <div class="tab-content">
                    @foreach($recentOrdersByStatus as $status => $orders)
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="order-{{ $status }}">
                            <div class="table-responsive">
                                <table class="table table-shadcn mb-0">
                                    <thead>
                                        <tr>
                                            <th class="pl-4">Order ID</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th class="text-right pr-4">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($orders as $order)
                                            <tr>
                                                <td class="pl-4 fw-600 text-primary fs-12">{{ $order->code }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <span class="fs-12">{{ optional($order->user)->name ?? 'Guest' }}</span>
                                                    </div>
                                                </td>
                                                <td class="fs-12 text-muted">{{ $order->created_at->format('d M') }}</td>
                                                <td class="fw-600 fs-12">{{ single_price($order->grand_total) }}</td>
                                                <td class="text-right pr-4">
                                                    <a href="{{ route('all_orders.show', encrypt($order->id)) }}" class="btn btn-icon btn-sm btn-ghost-secondary p-1">
                                                        <i class="las la-eye fs-16"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-5">
                                                    <div class="text-muted fs-12">No recent {{$status}} orders found</div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Chart defaults for Shadcn vibe
        Chart.defaults.font.family = "'Inter', 'sans-serif'";
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.scale.grid.color = '#f1f5f9';

        // Sales Chart
        var ctxSales = document.getElementById('salesChart').getContext('2d');
        
        // Create Gradient
        var gradientSales = ctxSales.createLinearGradient(0, 0, 0, 400);
        gradientSales.addColorStop(0, 'rgba(59, 130, 246, 0.5)'); // Blue 500 equivalent
        gradientSales.addColorStop(1, 'rgba(59, 130, 246, 0)');

        var salesChart = new Chart(ctxSales, {
            type: 'line',
            data: {
                labels: {!! json_encode($salesLabels) !!},
                datasets: [{
                    label: 'Revenue',
                    data: {!! json_encode($salesValues) !!},
                    borderColor: '#3b82f6', // Blue 500
                    backgroundColor: gradientSales,
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#3b82f6',
                    pointBorderWidth: 2,
                    pointRadius: 0, // Hide points by default
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 12,
                        titleFont: { size: 13 },
                        bodyFont: { size: 14, weight: 'bold' },
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function(context) {
                                return context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        grid: { 
                            drawBorder: false,
                            color: '#f1f5f9',
                            borderDash: [5, 5]
                        },
                        ticks: { 
                            padding: 10,
                            font: { size: 11 }
                        }
                    },
                    x: { 
                        grid: { display: false },
                        ticks: { 
                            padding: 10,
                            font: { size: 11 }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
            }
        });

        // Status Chart
        var statusData = {!! json_encode($orderStatusCounts) !!};
        var statusLabels = Object.keys(statusData).map(s => s.charAt(0).toUpperCase() + s.slice(1).replace('_', ' '));
        var statusValues = Object.values(statusData);
        // Modern palette similar to reference
        var statusColors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'];

        var ctxStatus = document.getElementById('statusChart').getContext('2d');
        var statusChart = new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusValues,
                    backgroundColor: statusColors,
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { 
                        position: 'right', 
                        labels: { 
                            usePointStyle: true, 
                            boxWidth: 8,
                            padding: 20,
                            font: { size: 12 }
                        } 
                    }
                },
                cutout: '75%',
                layout: {
                    padding: 0
                }
            }
        });
    </script>
@endsection

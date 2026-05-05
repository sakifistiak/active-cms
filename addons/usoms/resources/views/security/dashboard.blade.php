@extends('backend.layouts.app')

@section('content')

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">Order Shield Dashboard</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="bg-grad-1 text-white rounded-lg p-4">
                            <h4 class="mb-2">{{ $totalOrders }}</h4>
                            <span class="opacity-60">Total Orders Scanned</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="bg-grad-2 text-white rounded-lg p-4">
                            <h4 class="mb-2">{{ count($suspiciousOrders) }}</h4>
                            <span class="opacity-60">Suspicious Flagged</span>
                        </div>
                    </div>
                </div>

                <h5 class="mt-4 mb-3 h6">Recent Suspicious Activity</h5>
                <table class="table aiz-table mb-0">
                    <thead>
                        <tr>
                            <th>Order Code</th>
                            <th>Date</th>
                            <th>Customer Phone</th>
                            <th>Risk Factor</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($suspiciousOrders as $order)
                             @php
                                $address = json_decode($order->shipping_address);
                            @endphp
                            <tr>
                                <td>{{ $order->code }}</td>
                                <td>{{ $order->created_at->format('d-m-Y H:i') }}</td>
                                <td>{{ $address->phone ?? 'N/A' }}</td>
                                <td><span class="badge badge-inline badge-danger">High Risk (Duplicate)</span></td>
                                <td class="text-right">
                                    <a href="{{ route('all_orders.show', encrypt($order->id)) }}" class="btn btn-soft-primary btn-icon btn-circle btn-sm">
                                        <i class="las la-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

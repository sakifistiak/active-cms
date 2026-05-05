@extends('backend.layouts.app')


@section('content')
@include('bizbot::partials.license_overlay')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h3>Abandoned Carts</h3>
            <a href="{{ route('bizbot.settings') }}" class="btn btn-secondary btn-sm">Back to Settings</a>
        </div>
        <div class="card-body">
            
            <div class="mb-3">
                <form method="GET" class="d-flex gap-2">
                    <select name="status" class="form-select w-auto">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="reminded" {{ request('status') == 'reminded' ? 'selected' : '' }}>Reminded</option>
                        <option value="converted" {{ request('status') == 'converted' ? 'selected' : '' }}>Converted</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                    <a href="{{ route('bizbot.abandoned_cart') }}" class="btn btn-light btn-sm">Reset</a>
                </form>
            </div>

            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Cart Value</th>
                        <th>Status</th>
                        <th>Attempts</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($carts as $cart)
                        @php 
                            $details = json_decode($cart->customer_details, true);
                            $contents = json_decode($cart->cart_contents, true);
                            $total = 0;
                            foreach($contents as $c) $total += ($c['price'] * $c['quantity']);
                        @endphp
                        <tr>
                            <td>{{ $cart->created_at }}</td>
                            <td>{{ $details['first_name'] ?? '-' }} {{ $details['last_name'] ?? '' }}</td>
                            <td>{{ $cart->phone }}</td>
                            <td>{{ number_format($total, 2) }}</td>
                            <td>
                                <select class="form-select form-select-sm status-change" data-id="{{ $cart->id }}">
                                    <option value="pending" {{ $cart->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="reminded" {{ $cart->status == 'reminded' ? 'selected' : '' }}>Reminded</option>
                                    <option value="converted" {{ $cart->status == 'converted' ? 'selected' : '' }}>Converted</option>
                                    <option value="expired" {{ $cart->status == 'expired' ? 'selected' : '' }}>Expired</option>
                                </select>
                            </td>
                            <td>{{ $cart->attempt_count }}</td>
                            <td>
                                <button class="btn btn-sm btn-success btn-send-wa" data-id="{{ $cart->id }}">Send WA</button>
                                <button class="btn btn-sm btn-info btn-convert" data-id="{{ $cart->id }}">Convert</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">No abandoned carts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            
            {{ $carts->links() }}
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // Status Change
    document.querySelectorAll('.status-change').forEach(el => {
        el.addEventListener('change', function() {
            let id = this.dataset.id;
            let status = this.value;
            fetch("{{ route('bizbot.ac.update_status') }}", {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                body: JSON.stringify({ id: id, status: status })
            }).then(r => r.json()).then(res => {
                if(res.success) alert('Status Updated');
            });
        });
    });

    // Send WA
    document.querySelectorAll('.btn-send-wa').forEach(el => {
        el.addEventListener('click', function() {
            if(!confirm('Send recovery message?')) return;
            let id = this.dataset.id;
            fetch("{{ route('bizbot.ac.send_message') }}", {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                body: JSON.stringify({ id: id })
            }).then(r => r.json()).then(res => {
                if(res.success) alert('Message Sent');
                else alert('Failed: ' + res.data);
            });
        });
    });

    // Convert
    document.querySelectorAll('.btn-convert').forEach(el => {
        el.addEventListener('click', function() {
            let id = this.dataset.id;
            fetch("{{ route('bizbot.ac.convert') }}", {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                body: JSON.stringify({ id: id })
            }).then(r => r.json()).then(res => {
                alert(res.message);
                location.reload();
            });
        });
    });

});
</script>
@endsection

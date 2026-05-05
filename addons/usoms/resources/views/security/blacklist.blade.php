@extends('backend.layouts.app')

@section('content')

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">Add Number to Blacklist</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('usoms.security.blacklist.add') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="+8801..." required>
                    </div>
                    <button type="submit" class="btn btn-danger">Block Number</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">Blacklisted Numbers</h5>
            </div>
            <div class="card-body">
                <ul class="list-group">
                    @foreach($numbers as $phone)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            {{ $phone }}
                            <a href="{{ route('usoms.security.blacklist.remove', $phone) }}" class="btn btn-sm btn-soft-danger">Remove</a>
                        </li>
                    @endforeach
                    @if(empty($numbers))
                        <li class="list-group-item text-center text-muted">No numbers blocked.</li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div>

@endsection

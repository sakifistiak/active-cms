@extends('backend.layouts.app')

@section('content')

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">Courier Configuration</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('usoms.courier.update_config') }}" method="POST">
                    @csrf
                    
                    <div class="card shadow-none bg-light border">
                        <div class="card-header border-bottom-0">
                            <h6 class="mb-0">Steadfast Courier</h6>
                        </div>
                        <div class="card-body">
                            @php
                                $creds = $steadfastConfig ? json_decode($steadfastConfig->api_credentials, true) : [];
                            @endphp
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Enable</label>
                                <div class="col-md-9">
                                    <label class="aiz-switch aiz-switch-success mb-0">
                                        <input type="checkbox" name="steadfast_status" @if($steadfastConfig && $steadfastConfig->status) checked @endif>
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">API Key</label>
                                <div class="col-md-9">
                                    <input type="text" name="steadfast_api_key" value="{{ $creds['api_key'] ?? '' }}" class="form-control" placeholder="API Key">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Secret Key</label>
                                <div class="col-md-9">
                                    <input type="text" name="steadfast_secret_key" value="{{ $creds['secret_key'] ?? '' }}" class="form-control" placeholder="Secret Key">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Base URL</label>
                                <div class="col-md-9">
                                    <input type="text" name="steadfast_base_url" value="{{ $creds['base_url'] ?? 'https://portal.steadfast.com.bd/api/v1' }}" class="form-control" placeholder="https://portal.steadfast.com.bd/api/v1">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-none bg-light border mt-4">
                        <div class="card-header border-bottom-0">
                            <h6 class="mb-0">Pathao Courier</h6>
                        </div>
                        <div class="card-body">
                            @php
                                $pCreds = $pathaoConfig ? json_decode($pathaoConfig->api_credentials, true) : [];
                            @endphp
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Enable</label>
                                <div class="col-md-9">
                                    <label class="aiz-switch aiz-switch-success mb-0">
                                        <input type="checkbox" name="pathao_status" @if($pathaoConfig && $pathaoConfig->status) checked @endif>
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Base URL</label>
                                <div class="col-md-9">
                                    <input type="text" name="pathao_base_url" value="{{ $pCreds['base_url'] ?? 'https://courier-api-sandbox.pathao.com' }}" class="form-control" placeholder="https://courier-api-sandbox.pathao.com">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-md-3 col-form-label">Client ID</label>
                                <div class="col-md-9">
                                    <input type="text" name="pathao_client_id" value="{{ $pCreds['client_id'] ?? '' }}" class="form-control" placeholder="Client ID">
                                </div>
                            </div>
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label">Client Secret</label>
                                <div class="col-md-9">
                                    <input type="text" name="pathao_client_secret" value="{{ $pCreds['client_secret'] ?? '' }}" class="form-control" placeholder="Client Secret">
                                </div>
                            </div>
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label">Username (Email)</label>
                                <div class="col-md-9">
                                    <input type="text" name="pathao_username" value="{{ $pCreds['username'] ?? '' }}" class="form-control" placeholder="Email">
                                </div>
                            </div>
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label">Password</label>
                                <div class="col-md-9">
                                    <input type="text" name="pathao_password" value="{{ $pCreds['password'] ?? '' }}" class="form-control" placeholder="Password">
                                </div>
                            </div>
                             <div class="form-group row">
                                <label class="col-md-3 col-form-label">Store ID (Optional)</label>
                                <div class="col-md-9">
                                    <input type="text" name="pathao_store_id" value="{{ $pCreds['store_id'] ?? '' }}" class="form-control" placeholder="Auto-fetched if empty">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0 text-right">
                        <button type="submit" class="btn btn-primary">Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

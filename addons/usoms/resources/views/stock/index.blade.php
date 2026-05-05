@extends('backend.layouts.app')

@section('content')

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header row gutters-5">
                <div class="col text-center text-md-left">
                    <h5 class="mb-md-0 h6">Stock Intelligence</h5>
                </div>
                <div class="col-md-4">
                    <form class="" id="sort_products" action="" method="GET">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="search" name="search" @isset($sort_search) value="{{ $sort_search }}" @endisset placeholder="Type name & Enter">
                        </div>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <table class="table aiz-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th data-breakpoints="sm">Current Stock</th>
                            <th data-breakpoints="sm">WAC Cost</th>
                            <th data-breakpoints="sm">Total Value</th>
                            <th class="text-right">Options</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $key => $product)
                            <tr>
                                <td>{{ ($key+1) + ($products->currentPage() - 1)*$products->perPage() }}</td>
                                <td>
                                    <div class="row gutters-5 w-200px w-md-300px mw-100">
                                        <div class="col-auto">
                                            <img src="{{ uploaded_asset($product->thumbnail_img) }}" alt="Image" class="size-50px img-fit">
                                        </div>
                                        <div class="col">
                                            <span class="text-muted text-truncate-2">{{ $product->getTranslation('name') }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $qty = $product->current_stock;
                                        if($product->stocks->count() > 0){
                                            $qty = $product->stocks->sum('qty');
                                        }
                                    @endphp
                                    <span class="badge badge-inline badge-info">{{ $qty }}</span>
                                </td>
                                <td>{{ single_price($product->purchase_price) }}</td>
                                <td>{{ single_price($qty * $product->purchase_price) }}</td>
                                <td class="text-right">
                                    <a href="#" onclick="showPurchaseModal({{ $product->id }})" class="btn btn-soft-primary btn-icon btn-circle btn-sm" title="Add Purchase">
                                        <i class="las la-plus"></i>
                                    </a>
                                    <a href="#" onclick="showAdjustmentModal({{ $product->id }})" class="btn btn-soft-danger btn-icon btn-circle btn-sm" title="Adjust Stock">
                                        <i class="las la-wrench"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="aiz-pagination">
                    {{ $products->appends(request()->input())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('modal')
    <div class="modal fade" id="purchase_modal">
        <div class="modal-dialog">
            <div class="modal-content" id="purchase_modal_content">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>

    <div class="modal fade" id="adjustment_modal">
        <div class="modal-dialog">
            <div class="modal-content" id="adjustment_modal_content">
                <!-- Content loaded via AJAX -->
            </div>
        </div>
    </div>
@endsection

@section('script')
<script type="text/javascript">
    function showPurchaseModal(id){
        $.post('{{ route('usoms.stock.purchase_modal') }}', {_token:'{{ @csrf_token() }}', id:id}, function(data){
            $('#purchase_modal_content').html(data);
            $('#purchase_modal').modal('show');
        });
    }

    function showAdjustmentModal(id){
        $.post('{{ route('usoms.stock.adjustment_modal') }}', {_token:'{{ @csrf_token() }}', id:id}, function(data){
            $('#adjustment_modal_content').html(data);
            $('#adjustment_modal').modal('show');
        });
    }
</script>
@endsection

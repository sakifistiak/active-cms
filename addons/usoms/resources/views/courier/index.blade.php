@extends('backend.layouts.app')

@section('content')

<div class="card">
    <form class="" action="" id="sort_orders" method="GET">
        <div class="card-header row gutters-5">
            <div class="col">
                <h5 class="mb-0 h6">Courier Shipments</h5>
            </div>
            <div class="col-lg-3">
                <div class="form-group mb-0">
                    <input type="text" class="aiz-date-range form-control" value="{{ $date }}" name="date" placeholder="{{ translate('Filter by date') }}" data-format="DD-MM-Y" data-separator=" to " data-advanced-range="true" autocomplete="off">
                </div>
            </div>
            <div class="col-lg-3">
                <div class="form-group mb-0">
                    <input type="text" class="form-control" id="search" name="search" @isset($sort_search) value="{{ $sort_search }}" @endisset placeholder="{{ translate('Type Order Code & hit Enter') }}">
                </div>
            </div>
            <div class="col-auto">
                <div class="form-group mb-0">
                    <button type="submit" class="btn btn-primary">{{ translate('Filter') }}</button>
                </div>
            </div>
        </div>
    </form>
    <div class="card-body">
        <form id="bulk-action-form" action="" method="POST" target="_blank">
            @csrf
            <div class="row mb-3">
                <div class="col-lg-3">
                        <select name="bulk_action" id="bulk_action" class="form-control" >
                            <option value="">{{ translate('Bulk Actions') }}</option>
                            <option value="print_label">{{ translate('Print Labels') }}</option>
                            <option value="print_invoice">{{ translate('Print Invoices') }}</option>
                            <option value="send_to_courier">{{ translate('Send to Courier') }}</option>
                        </select>
                </div>
                <div class="col-lg-2">
                    <button type="button" class="btn btn-primary" onclick="submitBulkAction()">{{ translate('Apply') }}</button>
                </div>
            </div>
            <input type="hidden" name="order_ids" id="bulk_order_ids">
            <input type="hidden" name="courier_code" id="bulk_courier_code">
        </form>
        <table class="table aiz-table mb-0">
            <thead>
                <tr>
                    <th width="40">
                        <div class="checkbox-inline">
                            <label class="checkbox">
                                <input type="checkbox" id="check-all">
                                <span></span>
                            </label>
                        </div>
                    </th>
                    <th>Order Code</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th data-breakpoints="lg">Courier Status</th>
                    <th class="text-right">Options</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $key => $order)
                    @php
                        $shipment = \Illuminate\Support\Facades\DB::table('usoms_courier_shipments')->where('order_id', $order->id)->first();
                    @endphp
                    <tr>
                        <td>
                            <div class="checkbox-inline">
                                <label class="checkbox">
                                    <input type="checkbox" class="check-one" name="id[]" value="{{$order->id}}">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                        <td>{{ $order->code }}</td>
                        <td>{{ $order->created_at->format('d-m-Y') }}</td>
                        <td>{{ $order->user->name ?? 'Guest' }}</td>
                        <td>{{ single_price($order->grand_total) }}</td>
                        <td>
                            @if($shipment)
                                <span class="badge badge-inline badge-success">{{ $shipment->status }}</span>
                                <br><small>{{ $shipment->tracking_code }}</small>
                            @else
                                <span class="badge badge-inline badge-secondary">Not Sent</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if(!$shipment)
                                <a href="javascript:void(0)" 
                                   onclick="sendToCourier({{ $order->id }}, '{{ route('usoms.courier.send_order', $order->id) }}', '{{ addslashes($order->shipping_address->name ?? '') }}', '{{ $order->shipping_address->phone ?? '' }}', '{{ addslashes($order->shipping_address->address ?? '') }}', '{{ $order->grand_total }}')" 
                                   class="btn btn-primary btn-sm">
                                    {{ translate('Send to Courier') }}
                                </a>
                            @else
                                <a href="{{ route('usoms.courier.print_label', $order->id) }}" class="btn btn-soft-warning btn-icon btn-circle btn-sm" title="Print Label" target="_blank">
                                    <i class="las la-print"></i>
                                </a>
                            @endif
                            
                            <a href="{{ route('usoms.courier.print_invoice', $order->id) }}" class="btn btn-soft-primary btn-icon btn-circle btn-sm" title="{{ translate('Download Invoice') }}">
                                <i class="las la-file-invoice"></i>
                            </a>
                            
                            <a href="{{ route('all_orders.show', encrypt($order->id)) }}" class="btn btn-soft-info btn-icon btn-circle btn-sm" title="View Details">
                                <i class="las la-eye"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="aiz-pagination">
            {{ $orders->appends(request()->input())->links() }}
        </div>
    </div>
</div>

@endsection

@section('modal')
    <!-- Pathao Send Modal -->
    <div class="modal fade" id="pathaoSendModal" tabindex="-1" role="dialog" aria-labelledby="pathaoSendModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pathaoSendModalLabel">{{ translate('Send to Pathao Courier') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="pathaoSendForm" action="" method="POST">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" name="courier_code" value="pathao">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ translate('Recipient Name') }}</label>
                                    <input type="text" class="form-control" name="recipient_name" id="pathao_recipient_name" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ translate('Recipient Phone') }}</label>
                                    <input type="text" class="form-control" name="recipient_phone" id="pathao_recipient_phone" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>{{ translate('Address') }}</label>
                            <input type="text" class="form-control" name="recipient_address" id="pathao_recipient_address" readonly>
                        </div>

                        <hr>
                        <h6>{{ translate('Pathao Delivery Details') }}</h6>
                        <small class="text-muted">{{ translate('Enter City and Zone IDs from your Pathao Panel.') }}</small>

                        <div class="row mt-2">
                            <div class="col-md-12 mb-2">
                                <label>{{ translate('Input Method') }}</label> <br>
                                <div class="custom-control custom-radio custom-control-inline">
                                  <input type="radio" id="method_select" name="search_method" class="custom-control-input" checked onchange="togglePathaoInput('select')">
                                  <label class="custom-control-label" for="method_select">{{ translate('Select Mapped City') }}</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                  <input type="radio" id="method_manual" name="search_method" class="custom-control-input" onchange="togglePathaoInput('manual')">
                                  <label class="custom-control-label" for="method_manual">{{ translate('Manual Input') }}</label>
                                </div>
                            </div>
                        </div>

                        <!-- Select Input -->
                        <div class="row" id="pathao_select_container">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>{{ translate('Select City (Mapped)') }}</label>
                                    <select class="form-control select2" id="pathao_mapped_city_select" onchange="updatePathaoIds(this)" style="width: 100%;">
                                        <option value="">{{ translate('Select a city...') }}</option>
                                        @if(isset($mappedCities))
                                            @foreach($mappedCities as $city)
                                                <option value="{{ $city->courier_zone_id }}">{{ $city->city_name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted">{{ translate('Only cities mapped in Zone Mapping will appear here.') }}</small>
                                </div>
                            </div>
                        </div>

                        <!-- Manual Inputs (Hidden by default based on radio) -->
                        <div class="row mt-2" id="pathao_manual_container" style="display: none;">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ translate('City ID') }} <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="recipient_city" id="pathao_manual_city" required placeholder="Ex: 5">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ translate('Zone ID') }} <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="recipient_zone" id="pathao_manual_zone" required placeholder="Ex: 123">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ translate('Store ID') }} <small>(Optional)</small></label>
                                    <input type="text" class="form-control" name="store_id" id="pathao_store_id" placeholder="Leave empty for default">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ translate('Item Type') }}</label>
                                    <select class="form-control" name="item_type">
                                        <option value="2">{{ translate('Parcel') }}</option>
                                        <option value="1">{{ translate('Document') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ translate('Item Weight') }} (kg)</label>
                                    <input type="number" step="0.1" class="form-control" name="item_weight" value="0.5">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>{{ translate('Amount to Collect') }}</label>
                            <input type="number" class="form-control" name="amount_to_collect" id="pathao_amount_to_collect" required>
                        </div>
                        
                        <div class="form-group">
                            <label>{{ translate('Description') }}</label>
                            <textarea class="form-control" name="item_description" id="pathao_description"></textarea>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ translate('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ translate('Confirm Send') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    


    <!-- Courier Selection Modal -->
    <div class="modal fade" id="courierSelectModal" tabindex="-1" role="dialog" aria-labelledby="courierSelectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="courierSelectModalLabel">{{ translate('Select Courier Service') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>{{ translate('Which courier service would you like to use?') }}</p>
                    <div class="list-group">
                        @foreach($activeCouriers as $courier)
                            <a href="#" class="list-group-item list-group-item-action courier-option" data-code="{{ $courier->courier_code }}">
                                {{ ucfirst($courier->courier_code) }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        $(document).on("change", "#check-all", function() {
            if(this.checked) {
                $('.check-one').each(function() {
                    this.checked = true;
                });
            } else {
                $('.check-one').each(function() {
                    this.checked = false;
                });
            }
        });

        var selectedOrderId = null;
        var activeCouriersCount = {{ $activeCouriers->count() }};
        var isBulkAction = false;

        function sendToCourier(orderId, url, recipientName, recipientPhone, recipientAddress, amountToCollect) {
            console.log("Send to Courier CLICKED: ", orderId, url, activeCouriersCount);
            isBulkAction = false;
            
            var handlePathao = function() {
                // Populate Modal
                $('#pathao_recipient_name').val(recipientName);
                $('#pathao_recipient_phone').val(recipientPhone);
                $('#pathao_recipient_address').val(recipientAddress);
                $('#pathao_amount_to_collect').val(amountToCollect);
                
                var cleanUrl = url.split('?')[0]; // Remove query params if any
                $('#pathaoSendForm').attr('action', cleanUrl);

                $('#pathaoSendModal').modal('show');
                $('#courierSelectModal').modal('hide');
            };

            if (activeCouriersCount > 1) {
                // Show Courier Select Modal first
                selectedOrderId = orderId;
                $('#courierSelectModal').modal('show');
                
                // Unbind previous clicks to prevent duplicates
                $('.courier-option').off('click').on('click', function(e) {
                     e.preventDefault();
                     var code = $(this).data('code');
                     
                     if (isBulkAction) {
                         $('#bulk_courier_code').val(code);
                         $('#bulk-action-form').submit();
                     } else {
                         if (code === 'pathao') {
                             handlePathao();
                         } else {
                             // Normal flow for others
                             var finalUrl = url + (url.indexOf('?') >= 0 ? '&' : '?') + 'courier_code=' + code;
                             window.location.href = finalUrl;
                         }
                     }
                });
            } else {
                // Single Courier Check
                var singleCourierCode = "{{ $activeCouriers->first()->courier_code ?? '' }}";
                
                if (singleCourierCode === 'pathao') {
                    handlePathao();
                } else {
                     window.location.href = url;
                }
            }
        }

        function togglePathaoInput(type) {
            if (type === 'select') {
                $('#pathao_select_container').show();
                $('#pathao_manual_container').hide();
                $('#pathao_manual_city').prop('required', false);
                $('#pathao_manual_zone').prop('required', false);
                $('#pathao_mapped_city_select').prop('required', true);
            } else {
                $('#pathao_select_container').hide();
                $('#pathao_manual_container').show();
                $('#pathao_manual_city').prop('required', true);
                $('#pathao_manual_zone').prop('required', true);
                $('#pathao_mapped_city_select').prop('required', false);
            }
        }

        function updatePathaoIds(selectElement) {
            var value = $(selectElement).val();
            if (value) {
                var parts = value.split(':');
                if (parts.length === 2) {
                    $('#pathao_manual_city').val(parts[0]);
                    $('#pathao_manual_zone').val(parts[1]);
                }
            } else {
                // Clear manual inputs if deselecting (optional)
                // $('#pathao_manual_city').val('');
                // $('#pathao_manual_zone').val('');
            }
        }

        function submitBulkAction() {
            var action = $('#bulk_action').val();
            if (action == "") {
                AIZ.plugins.notify('warning', "{{ translate('Please select an action') }}");
                return;
            }
            
            var ids = [];
            $('.check-one:checked').each(function() {
                ids.push($(this).val());
            });

            if (ids.length == 0) {
                AIZ.plugins.notify('warning', "{{ translate('Please select at least one order') }}");
                return;
            }

            $('#bulk_order_ids').val(ids.join(','));

            if (action == 'print_label') {
                $('#bulk-action-form').attr('action', '{{ route("usoms.courier.bulk_label") }}');
                $('#bulk-action-form').submit();
            } else if (action == 'print_invoice') {
                $('#bulk-action-form').attr('action', '{{ route("usoms.courier.bulk_invoice") }}');
                $('#bulk-action-form').submit();
            } else if (action == 'send_to_courier') {
                isBulkAction = true;
                $('#bulk-action-form').attr('action', '{{ route("usoms.courier.bulk_send") }}');
                
                if (activeCouriersCount > 1) {
                    $('#courierSelectModal').modal('show');
                    
                    $('.courier-option').off('click').on('click', function(e) {
                         e.preventDefault();
                         var code = $(this).data('code');
                         $('#bulk_courier_code').val(code);
                         $('#courierSelectModal').modal('hide');
                         $('#bulk-action-form').submit();
                    });
                } else {
                    var singleCourierCode = "{{ $activeCouriers->first()->courier_code ?? '' }}";
                    $('#bulk_courier_code').val(singleCourierCode);
                    $('#bulk-action-form').submit();
                }
            }
        }
    </script>
@endsection

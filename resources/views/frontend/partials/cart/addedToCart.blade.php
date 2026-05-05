<link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* Main Bengali Font */
.modal-content,
#quick-checkout-form {
    font-family: 'Noto Serif Bengali', serif;
}

/* Inputs & text */
#quick-checkout-form input,
#quick-checkout-form textarea,
#quick-checkout-form label,
#quick-checkout-form button,
#quick-checkout-form span,
#quick-checkout-form div {
    font-family: 'Noto Serif Bengali', serif;
}

/* Icon fix */
#quick-checkout-form i,
#quick-checkout-form .las,
#quick-checkout-form .la {
    font-family: 'Line Awesome Free' !important;
    font-weight: 900;
}

</style>
<div class="modal-body p-4">

    <div class="text-center mb-4">
        <h4 class="fw-700 text-dark">ক্যাশ অন ডেলিভারিতে অর্ডার করতে আপনার তথ্য দিন</h4>
    </div>

    <form id="quick-checkout-form" action="{{ route('checkout.quick') }}" method="POST">
        @csrf
        <div class="row">
            <div class="col-12">
                <!-- Name -->
                <div class="form-group mb-3">
                    <label class="mb-1 fw-600">আপনার নাম <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="las la-user"></i></span>
                        </div>
                        <input type="text" class="form-control" name="name" value="{{ $shipping_info['name'] ?? '' }}" required placeholder="আপনার নাম">
                    </div>
                </div>

                <!-- Phone -->
                <div class="form-group mb-3">
                    <label class="mb-1 fw-600">আপনার মোবাইল নাম্বার <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="las la-phone"></i></span>
                        </div>
                        <input type="tel" class="form-control" name="phone" value="{{ $shipping_info['phone'] ?? '' }}" required placeholder="আপনার মোবাইল নাম্বার">
                    </div>
                </div>

                <!-- Address -->
                <div class="form-group mb-3">
                    <label class="mb-1 fw-600">আপনার সম্পূর্ণ ঠিকানা <span class="text-danger">*</span></label>
                    <div class="input-group">
                         <div class="input-group-prepend">
                            <span class="input-group-text"><i class="las la-map-marker"></i></span>
                        </div>
                        <textarea class="form-control" name="address" rows="2" required placeholder="আপনার সম্পূর্ণ ঠিকানা">{{ $shipping_info['address'] ?? '' }}</textarea>
                    </div>
                </div>

                @if(get_setting('shipping_type') == 'flat_shipping_charge')
    @php
        $custom_shipping_options = json_decode(get_setting('flat_shipping_charge_cost'), true);
    @endphp

    @if(is_array($custom_shipping_options) && count($custom_shipping_options) > 0)

        <style>
            /* ===== Shipping Method UI ===== */
            .shipping-area-box {
                font-family: 'Noto Serif Bengali', serif;
            }

            .shipping-option {
                display: block;
                cursor: pointer;
                margin-bottom: 10px;
            }

            .shipping-option input {
                display: none;
            }

            .shipping-option-inner {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 14px 16px;
                border: 1.5px solid #d1d5db;
                border-radius: 8px;
                background: #ffffff;
                transition: all 0.25s ease;
            }

            .shipping-left {
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .shipping-title {
                font-size: 15px;
                font-weight: 600;
                color: #111827;
            }

            .shipping-price {
                font-size: 15px;
                font-weight: 700;
                color: #111827;
                white-space: nowrap;
            }

            .radio-dot {
                width: 18px;
                height: 18px;
                border: 2px solid #9ca3af;
                border-radius: 50%;
                position: relative;
            }

            .radio-dot::after {
                content: "";
                width: 10px;
                height: 10px;
                background: #f59e0b;
                border-radius: 50%;
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) scale(0);
                transition: 0.2s ease;
            }

            .shipping-option input:checked + .shipping-option-inner {
                border-color: #f59e0b;
                background: #fff7ed;
            }

            .shipping-option input:checked + .shipping-option-inner .radio-dot {
                border-color: #f59e0b;
            }

            .shipping-option input:checked + .shipping-option-inner .radio-dot::after {
                transform: translate(-50%, -50%) scale(1);
            }
        </style>

        <div class="form-group mb-3 shipping-area-box">
            <label class="mb-2 fw-700">
                শিপিং মেথড <span class="text-danger">*</span>
            </label>

            @foreach($custom_shipping_options as $key => $option)
                <label class="shipping-option">
                    <input type="radio"
                           name="shipping_option_index"
                           value="{{ $key }}"
                           data-cost="{{ $option['cost'] }}"
                           onchange="updateCustomShipping(this)"
                           @if($key == 0) checked @endif>

                    <div class="shipping-option-inner">
                        <div class="shipping-left">
                            <span class="radio-dot"></span>
                            <span class="shipping-title">
                                {{ $option['name'] }}
                            </span>
                        </div>

                        <div class="shipping-price">
                            {{ single_price($option['cost']) }}
                        </div>
                    </div>
                </label>
            @endforeach
        </div>

        <!-- Map to backend carrier -->
        <input type="hidden" name="carrier_id" id="custom_carrier_id" value="0">

    @endif
@endif




                <!-- Coupon -->
                 <div class="form-group mb-3">
                    @php
                        $coupon_code = $carts->first() ? $carts->first()->coupon_code : null;
                    @endphp
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="কুপন কোড" name="coupon_code" value="{{ $coupon_code }}" @if($coupon_code) readonly @endif>
                        <div class="input-group-append">
                            @if($coupon_code)
                                <button class="btn btn-danger text-white fw-700" type="button" onclick="removeCoupon()">{{ translate('Remove') }}</button>
                            @else
                                <button class="btn btn-warning text-white fw-700" type="button" onclick="applyCoupon()">এপ্লাই</button>
                            @endif
                        </div>
                    </div>
                 </div>

                <!-- Product Summary -->
                <div class="border-top border-bottom py-3 mb-3">
                    @php
                        $subtotal = 0;
                        // $shipping = 0; // Fixed: Do not overwrite shipping passed from controller
                    @endphp

                    @foreach ($carts as $key => $cartItem)
                        @php
                            $product = $cartItem->product;
                            $subtotal += cart_product_price($cartItem, $product, false) * $cartItem->quantity;
                        @endphp
                        <div class="d-flex align-items-center mb-3" id="cart-item-{{ $cartItem->id }}">
                            <div class="mr-3">
                                <span class="position-relative d-inline-block">
                                    <img src="{{ uploaded_asset($product->thumbnail_img) }}" class="img-fit size-60px rounded" alt="{{ $product->getTranslation('name') }}">
                                    <span class="position-absolute top-0 right-0 transform-translate-50 badge badge-circle badge-primary" style="padding: 0.3rem;">{{ $cartItem->quantity }}</span>
                                </span>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fs-14 fw-600 text-truncate-2 mb-0">{{ $product->getTranslation('name') }}</h6>
                            </div>
                            <div class="pl-3 text-right">
                                <div class="fs-14 fw-700 text-dark">{{ single_price(cart_product_price($cartItem, $product, false) * $cartItem->quantity) }}</div>
                                <button type="button" class="btn btn-sm btn-icon btn-soft-danger rounded-circle mt-1" onclick="removeFromCartPopup({{ $cartItem->id }})">
                                    <i class="las la-times"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>



                <!-- Order Note -->
                <div class="form-group mb-3">
                    <label class="mb-1 fw-600">অর্ডার নোট</label>
                    <textarea class="form-control" name="order_note" rows="2" placeholder="অর্ডার নোট"></textarea>
                </div>
                
                 <input type="hidden" name="country_id" value="{{ get_active_countries()->first()->id }}">
                 <input type="hidden" name="payment_option" value="cash_on_delivery" id="payment_option_input">


                <!-- Upsell (Simplified - Single Item) -->
                @if(isset($product) && $product != null)
                    @php
                        $related_products = get_frequently_bought_products($product);
                    @endphp
                    @if(count($related_products) > 0)
                        @php $upsell_product = $related_products->first(); @endphp
                        <div class="bg-soft-info border border-info p-3 rounded mb-3">
                            <div class="custom-control custom-checkbox d-flex align-items-center">
                                <input type="checkbox" class="custom-control-input" id="upsell_product" name="upsell_product_id" value="{{ $upsell_product->id }}" onchange="toggleUpsell(this)">
                                <label class="custom-control-label fw-600 text-dark d-flex align-items-center w-100 pl-2" for="upsell_product">
                                    <span class="flex-grow-1">
                                        {{ translate('Add') }} 
                                        <span class="fw-700 text-primary">{{ $upsell_product->getTranslation('name') }}</span> 
                                        {{ translate('for just') }} 
                                        <span class="fw-700 text-dark">{{ home_discounted_base_price($upsell_product) }}</span>
                                    </span>
                                    <img src="{{ uploaded_asset($upsell_product->thumbnail_img) }}" class="img-fit size-40px ml-2 rounded" alt="{{ $upsell_product->getTranslation('name') }}">
                                </label>
                            </div>
                             <div class="fs-12 text-muted ml-4 mt-1 pl-1">
                                 একই ডেলিভারি চার্জে পেয়ে যাচ্ছেন
                            </div>
                        </div>
                    @endif
                @endif

                <!-- Totals -->
                <div class="list-group list-group-flush mb-3" style="border: 2px dashed #e8e8e8; border-radius: 6px;">
                    <!-- Subtotal -->
                    <div class="list-group-item d-flex justify-content-between align-items-center px-3 py-2 border-0">
                        <span class="fs-13 fw-600">সাব টোটাল</span>
                        <span class="fs-14 fw-700 text-dark" id="sub_total">{{ single_price($subtotal) }}</span>
                    </div>

                    <!-- Discount (Coupon) - Hidden by default if 0 -->
                    @php 
                        $coupon_discount = $carts->sum('discount');
                    @endphp
                    <div class="list-group-item d-flex justify-content-between align-items-center px-3 py-2 border-0" id="discount_row" style="@if($coupon_discount == 0) display:none; @endif">
                        <span class="fs-13 fw-600">{{ translate('Coupon Discount') }}</span>
                        <span class="fs-14 fw-700 text-dark" id="discount_amount">{{ single_price($coupon_discount) }}</span>
                    </div>

                    <!-- Shipping -->
                     <div class="list-group-item d-flex justify-content-between align-items-center px-3 py-2 border-0">
                        <span class="fs-13 fw-600">ডেলিতারী চার্জ</span>
                        <span class="fs-14 fw-700 text-dark" id="shipping_charge">{{ single_price($shipping) }}</span>
                    </div>
                


                     <!-- Grand Total -->
                     <div class="list-group-item d-flex justify-content-between align-items-center px-3 py-2 border-top bg-light">
                        <span class="fs-15 fw-700">সর্বমোট</span>
                         @php
                            $grand_total = ($subtotal + $shipping) - $coupon_discount;
                        @endphp
                        <span class="fs-16 fw-700 text-primary" id="total_amount">{{ single_price($grand_total) }}</span>
                    </div>
                </div>

                <!-- Buttons -->
                 <div class="mb-2">
                    <button type="submit" class="btn btn-warning btn-block btn-lg fw-700 text-white rounded-lg shadow-sm" style="background-color: #f39c12; border-color: #f39c12;" onclick="setPayment('cash_on_delivery')">
                        আপনার অর্ডার কনফার্ম করতে ক্লিক করুন
                    </button>
                    <div class="text-success text-center mt-2 fw-600 fs-12">
                         উপরের বাটনে ক্লিক করলে আপনার অর্ডারটি সাথে সাথে কনফার্ম হয়ে যাবে !
                    </div>
                 </div>
            </div>
        </div>
    </form>
</div>

<script>
    AIZ.plugins.bootstrapSelect('refresh');
    
    // Auto-calculate shipping if area is already selected (e.g. after reload)
    $(document).ready(function() {
        if ($('#quick-checkout-form #area_id').val()) {
            calculateShipping();
        }
        
        // Initialize custom shipping if present
        var checkedCustomOption = $('input[name="shipping_option_index"]:checked');
        if (checkedCustomOption.length > 0) {
            updateCustomShipping(checkedCustomOption[0]);
        }
    });

    function updateCustomShipping(input) {
        var index = $(input).val();
        $('#custom_carrier_id').val(index);
        calculateShipping();
    }

    function calculateShipping(){
        // console.log('calculateShipping called');
        var city_id = $('#quick-checkout-form #city_id').val();
        var area_id = $('#quick-checkout-form #area_id').val();
        var carrier_id = $('#custom_carrier_id').val(); // Get current selected option
        
        // console.log('City ID:', city_id, 'Area ID:', area_id, 'Carrier ID:', carrier_id);
        
        // We always want to calculate shipping if custom flat rate is active even without city_id? 
        // No, let's stick to existing logic but include carrier_id.
        // Actually, if flat_shipping_charge is on, we don't NEED city_id for calculation if it's independent.
        // But the check `if (city_id)` is there. 
        // I'll make it calculate even if city_id is missing IF it's flat_shipping_charge.
        
        var shippingType = '{{ get_setting('shipping_type') }}';

        if (city_id || shippingType == 'flat_shipping_charge') {
            $.post('{{ route('checkout.get_shipping_info') }}', { 
                _token: AIZ.data.csrf, 
                city_id: city_id, 
                area_id: area_id,
                carrier_id: carrier_id 
            }, function(data){
                if(data.result){
                    $('#quick-checkout-form #shipping_charge').html(data.shipping_charge);
                    $('#quick-checkout-form #total_amount').html(data.total_amount);
                }
            });
        }
    }

    $(document).on('change', '#quick-checkout-form #area_id', function() {
        calculateShipping();
    });

    $(document).on('change', '#quick-checkout-form #city_id', function() {
        get_areas($(this));
        calculateShipping();
    });

    function setPayment(method){
        $('#quick-checkout-form #payment_option_input').val(method);
    }

    function removeFromCartPopup(id){
        // Check item count
        var itemCount = $('#quick-checkout-form [id^="cart-item-"]').length;
        if(itemCount <= 1) {
            AIZ.plugins.notify('warning', '{{ translate("You cannot remove the last item from the cart") }}');
            return;
        }

        // alert('Click detected for ID: ' + id); // Debug 1
        console.log('Removing item:', id);
        
        // Optimistic UI
        $('#quick-checkout-form #cart-item-' + id).fadeOut(300, function() { $(this).remove(); });
        
        // Capture Form State
        var formData = {
            name: $('#quick-checkout-form input[name=name]').val(),
            phone: $('#quick-checkout-form input[name=phone]').val(),
            address: $('#quick-checkout-form textarea[name=address]').val(),
            city_id: $('#quick-checkout-form #city_id').val(),
            area_id: $('#quick-checkout-form #area_id').val(),
            order_note: $('#quick-checkout-form textarea[name=order_note]').val(),
            coupon_code: $('#quick-checkout-form input[name=coupon_code]').val()
        };

        // Send address info to Server so it can calculate shipping
        $.post('{{ route('cart.removeFromCart') }}', { 
            _token: AIZ.data.csrf, 
            id: id,
            city_id: formData.city_id,
            area_id: formData.area_id
        }, function(data){
            console.log('Remove response:', data);
            // alert('Server responded!'); // Debug 2
            
            if(data.modal_view){
                AIZ.plugins.notify('success', 'Item removed correctly');
                $('#addToCart .modal-content').html(data.modal_view);
                
                // Restore Form State
                $('#quick-checkout-form input[name=name]').val(formData.name);
                $('#quick-checkout-form input[name=phone]').val(formData.phone);
                $('#quick-checkout-form textarea[name=address]').val(formData.address);
                $('#quick-checkout-form textarea[name=order_note]').val(formData.order_note);
                $('#quick-checkout-form input[name=coupon_code]').val(formData.coupon_code);

                if(formData.city_id){
                    $('#quick-checkout-form #city_id').val(formData.city_id);
                    $('#quick-checkout-form #city_id').selectpicker('refresh');
                    // Skip calculation because backend already did it for the view
                    get_areas($('#quick-checkout-form #city_id'), formData.area_id, true);
                }

            } else {
                 $('#addToCart').modal('hide');
            }
            
            if (typeof updateNavCart === "function") {
                updateNavCart();
            }
            
        }).fail(function(xhr, status, error) {
            AIZ.plugins.notify('danger', 'Error removing item: ' + error);
        });
    }

    function toggleUpsell(el){
        if($(el).is(':checked')){
            var product_id = $(el).val();
            // Capture Form State (Reuse logic if needed, or make a shared function)
             var formData = {
                name: $('#quick-checkout-form input[name=name]').val(),
                phone: $('#quick-checkout-form input[name=phone]').val(),
                address: $('#quick-checkout-form textarea[name=address]').val(),
                city_id: $('#quick-checkout-form #city_id').val(),
                area_id: $('#quick-checkout-form #area_id').val(),
                order_note: $('#quick-checkout-form textarea[name=order_note]').val(),
                coupon_code: $('#quick-checkout-form input[name=coupon_code]').val()
            };

            $.post('{{ route('cart.addToCart') }}', { _token: AIZ.data.csrf, id: product_id, quantity: 1 }, function(data){
                updateNavCart();
                if(data.status == 1){
                   $('#addToCart .modal-content').html(data.modal_view);
                   
                   // Restore Form State
                    $('#quick-checkout-form input[name=name]').val(formData.name);
                    $('#quick-checkout-form input[name=phone]').val(formData.phone);
                    $('#quick-checkout-form textarea[name=address]').val(formData.address);
                    $('#quick-checkout-form textarea[name=order_note]').val(formData.order_note);
                    $('#quick-checkout-form input[name=coupon_code]').val(formData.coupon_code);

                   if(formData.city_id){
                        $('#quick-checkout-form #city_id').val(formData.city_id);
                        $('#quick-checkout-form #city_id').selectpicker('refresh');
                        get_areas($('#quick-checkout-form #city_id'), formData.area_id);
                    }

                } else {
                   AIZ.plugins.notify('danger', '{{ translate("Could not add item") }}');
                   $(el).prop('checked', false);
                }
            });
        }
    }

    // Handle Form Submit
    $('#quick-checkout-form').on('submit', function(e){
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]:focus'); // Find the button that was clicked
        if(btn.length == 0) btn = $(this).find('button[type="submit"]').first(); // Fallback

        var originalText = btn.html();
        btn.prop('disabled', true).html('{{ translate('Processing...') }}');
        
        $.ajax({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            url: $(this).attr('action'),
            type: "POST",
            data: $(this).serialize(),
            success: function(response){
                if(response.result == true){
                    AIZ.plugins.notify('success', response.message);
                    if(response.url){
                        window.location.href = response.url;
                    } else {
                        window.location.href = '{{ route('order_confirmed') }}';
                    }
                } else {
                    AIZ.plugins.notify('danger', response.message);
                    btn.prop('disabled', false).html(originalText);
                }
            },
            error: function(xhr){
                var errors = xhr.responseJSON.errors;
                if(errors){
                    $.each(errors, function(key, value){
                        AIZ.plugins.notify('danger', value[0]);
                    });
                } else {
                     AIZ.plugins.notify('danger', '{{ translate('Something went wrong') }}');
                }
                btn.prop('disabled', false).html(originalText);
            }
        });
    });
</script>

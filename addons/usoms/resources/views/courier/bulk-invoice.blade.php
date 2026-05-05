<!DOCTYPE html>
<html>
<head>
    <title>Bulk Invoices</title>
    <style>
        body { font-family: 'Arial', sans-serif; margin: 0; padding: 0.5in; font-size: 14px; line-height: 1.5; color: #333; }
        .invoice-wrapper { page-break-after: always; display: block; }
        .invoice-wrapper:last-child { page-break-after: auto; }
        .invoice-container { width: 100%; max-width: 800px; margin: 0 auto 40px auto; }
        
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; border-bottom: 2px solid #eee; padding-bottom: 20px; }
        .logo h1 { margin: 0; color: #333; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; }
        .company-info { text-align: right; font-size: 12px; color: #666; }
        
        .invoice-details { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .bill-to, .ship-to { width: 45%; }
        .title { font-weight: bold; text-transform: uppercase; color: #888; font-size: 11px; margin-bottom: 5px; border-bottom: 1px solid #eee; padding-bottom: 3px; }
        
        .meta-data { margin-bottom: 20px; text-align: right; }
        .meta-data span { display: inline-block; margin-left: 20px; font-weight: bold; }

        table.products { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table.products th { background: #f8f9fa; text-align: left; padding: 10px; border-bottom: 2px solid #ddd; font-weight: bold; font-size: 12px; text-transform: uppercase; color: #444; }
        table.products td { padding: 10px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; }
        table.products td.qty, table.products td.total { text-align: right; }
        
        .totals-area { float: right; width: 40%; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 5px 10px; text-align: right; }
        .totals-table tr.final { font-weight: bold; font-size: 16px; border-top: 2px solid #333; }
        
        .footer { margin-top: 50px; border-top: 1px solid #eee; padding-top: 20px; text-align: center; font-size: 12px; color: #999; clear: both; }
        
        @media print {
            body { padding: 30px; }
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.print()" style="padding: 10px 20px; background: #333; color: #fff; border: none; cursor: pointer; border-radius: 4px; position: fixed; top: 20px; right: 20px;">Print Invoices</button>

    @foreach($orders as $order)
    <div class="invoice-wrapper">
        <div class="invoice-container">
            <!-- Header -->
            <div class="header">
                <div class="logo">
                    <h1>{{ get_setting('site_name') }}</h1>
                </div>
                <div class="company-info">
                    <strong>{{ get_setting('site_name') }}</strong><br>
                    {{ get_setting('contact_address') }}<br>
                    {{ get_setting('contact_phone') }}<br>
                    {{ get_setting('contact_email') }}
                </div>
            </div>

            <!-- Meta -->
            <div class="meta-data">
                <span>INVOICE NO: #{{ $order->code }}</span>
                <span>DATE: {{ $order->created_at->format('d M, Y') }}</span>
            </div>

            <!-- Addresses -->
            <div class="invoice-details">
                <div class="bill-to">
                    <div class="title">Billing Address</div>
                    @php $billing = $order->billing_address; @endphp
                    @if($billing)
                        <strong>{{ $billing->name ?? '' }}</strong><br>
                        {{ $billing->address ?? '' }}<br>
                        {{ $billing->city ?? '' }}, {{ $billing->country ?? '' }}<br>
                        Phone: {{ $billing->phone ?? '' }}
                    @else
                        <p>N/A</p>
                    @endif
                </div>
                <div class="ship-to">
                    <div class="title">Shipping Address</div>
                    @php $shipping = $order->shipping_address; @endphp
                    @if($shipping)
                        <strong>{{ $shipping->name ?? '' }}</strong><br>
                        {{ $shipping->address ?? '' }}<br>
                        {{ $shipping->city ?? '' }}, {{ $shipping->country ?? '' }}<br>
                        Phone: {{ $shipping->phone ?? '' }}
                    @else
                        <p>N/A</p>
                    @endif
                </div>
            </div>

            <!-- Products -->
            <table class="products">
                <thead>
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 55%;">Product</th>
                        <th style="width: 15%; text-align:right;">Price</th>
                        <th style="width: 10%; text-align:right;">Qty</th>
                        <th style="width: 15%; text-align:right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->orderDetails as $key => $detail)
                    <tr>
                        <td>{{ $key+1 }}</td>
                        <td>
                            {{ $detail->product->name ?? 'Product N/A' }} 
                            @if($detail->variation)
                                <br><small class="text-muted">({{ $detail->variation }})</small>
                            @endif
                        </td>
                        <td class="qty">{{ single_price($detail->price / $detail->quantity) }}</td>
                        <td class="qty">{{ $detail->quantity }}</td>
                        <td class="total">{{ single_price($detail->price + $detail->tax) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Totals -->
            <div class="totals-area">
                <table class="totals-table">
                    <tr>
                        <td>Subtotal:</td>
                        <td>{{ single_price($order->orderDetails->sum('price')) }}</td>
                    </tr>
                    <tr>
                        <td>Shipping:</td>
                        <td>{{ single_price($order->shipping_cost) }}</td>
                    </tr>
                    <tr>
                        <td>Tax:</td>
                        <td>{{ single_price($order->orderDetails->sum('tax')) }}</td>
                    </tr>
                    <tr>
                        <td>Discount:</td>
                        <td>-{{ single_price($order->coupon_discount) }}</td>
                    </tr>
                    <tr class="final">
                        <td>Grand Total:</td>
                        <td>{{ single_price($order->grand_total) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;</td>
                        <td><small>{{ ucfirst(str_replace('_', ' ', $order->payment_type)) }}</small></td>
                    </tr>
                </table>
            </div>

            <!-- Footer -->
            <div class="footer">
                <p>Thank you for shopping with {{ get_setting('site_name') }}!</p>
                <p>For any queries, contact us at {{ get_setting('contact_email') }}</p>
            </div>
        </div>
    </div>
    @endforeach
</body>
</html>

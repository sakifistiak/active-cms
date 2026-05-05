<!DOCTYPE html>
<html>
<head>
    <title>Bulk Shipping Labels</title>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        @page { size: A4; margin: 5mm; }
        body { font-family: 'Arial', sans-serif; margin: 0; padding: 0; box-sizing: border-box; }
        
        .page-sheet {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-template-rows: repeat(3, 1fr);
            grid-gap: 5px;
            height: 280mm; /* Close to A4 height minus margins */
            page-break-after: always;
            margin-bottom: 5px;
        }
        .page-sheet:last-child {
            page-break-after: auto;
        }
        
        .label-container { 
            border: 1px solid #ddd;
            padding: 5px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            font-size: 10px; /* Base font size reduction */
        }
        
        /* Utility Classes */
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .flex { display: flex; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }
        .border-box { border: 1px solid #000; border-radius: 3px; padding: 3px; }
        
        /* Header */
        .header { text-align: center; margin-bottom: 2px; line-height: 1.1; }
        .logo-placeholder { 
            display: none; /* Hide big logo to save space */
        }
        .sender-name { font-weight: bold; font-size: 11px; }
        .sender-id { font-size: 9px; }

        /* Barcode Area */
        .barcode-container { margin: 2px 0; text-align: center; }
        .barcode-svg { width: 90%; height: 30px; }

        /* Info Section (QR + Details) */
        .info-section { display: flex; margin-bottom: 5px; align-items: center; }
        .qr-code { width: 50px; margin-right: 5px; } /* Smaller QR */
        .details-list { font-size: 9px; line-height: 1.2; flex-grow: 1; }

        /* Recipient Box */
        .recipient-box { margin-bottom: 5px; min-height: 50px; font-size: 10px; line-height: 1.2; }

        /* COD Box */
        .cod-section { 
            display: flex; 
            border: 1px solid #000; 
            border-radius: 3px; 
            margin-bottom: 5px; 
            overflow: hidden;
        }
        .cod-label { 
            width: 35%; 
            border-right: 1px solid #000; 
            padding: 2px; 
            font-weight: bold; 
            font-size: 11px; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cod-amount { 
            width: 65%; 
            padding: 2px; 
            text-align: right; 
            font-weight: bold; 
            font-size: 12px; 
        }

        /* Footer */
        .footer { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-end; 
            font-size: 8px;
            margin-top: auto;
        }
        .steadfast-logo svg {
            width: 60px;
            height: 12px;
        }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.print()" style="padding: 10px; margin-bottom: 10px; cursor: pointer; position:fixed; top:10px; right:10px;">Print Labels</button>
    
    @foreach($orders->chunk(12) as $chunk)
    <div class="page-sheet">
        @foreach($chunk as $order)
            @php
                $shipment = \Illuminate\Support\Facades\DB::table('usoms_courier_shipments')->where('order_id', $order->id)->first();
            @endphp
            <div class="label-container">
                <!-- Header -->
                <div class="header">
                    <div class="sender-name">{{ get_setting('site_name') }}</div>
                    <div style="font-size: 9px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ \Illuminate\Support\Str::limit(get_setting('contact_address'), 30) }}</div>
                    <div class="sender-id">ID: {{ $order->seller_id ?? 'ADMIN' }}</div>
                </div>

                <!-- Barcode -->
                <div class="barcode-container">
                    <svg class="barcode-svg" id="barcode-{{ $order->id }}"></svg>
                </div>

                <!-- Middle Section -->
                <div class="info-section">
                    <div class="qr-code">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(50)->generate('https://steadfast.com.bd/t/' . ($shipment->tracking_code ?? $order->code)) !!}
                    </div>
                    <div class="details-list">
                        <div><strong>Inv:</strong> {{ $order->code }}</div>
                        <div><strong>SF-ID:</strong> {{ $shipment->consignment_id ?? 'N/A' }}</div>
                    </div>
                </div>

                <!-- Recipient -->
                <div class="recipient-box border-box">
                    <div><strong>To:</strong> {{ \Illuminate\Support\Str::limit($order->shipping_address->name, 20) }}</div>
                    <div><strong>Ph:</strong> {{ $order->shipping_address->phone }}</div>
                    <div>{{ \Illuminate\Support\Str::limit($order->shipping_address->address, 50) }}</div>
                </div>

                <!-- COD -->
                <div class="cod-section">
                    <div class="cod-label">COD</div>
                    <div class="cod-amount">{{ single_price($order->grand_total) }}</div>
                </div>

                <!-- Footer -->
                <div class="footer">
                    <div class="date-time">
                        {{ date('d/m/y') }} {{ date('h:iA') }}
                    </div>
                    <div class="courier-brand">
                        <div class="steadfast-logo">
                            <span style="font-style: italic; font-weight: bold; font-size: 10px;">SteadFast</span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endforeach

    <script>
        @foreach($orders as $order)
        @php
             $shipment = \Illuminate\Support\Facades\DB::table('usoms_courier_shipments')->where('order_id', $order->id)->first();
             $trackingCode = $shipment->tracking_code ?? $order->code;
        @endphp
        JsBarcode("#barcode-{{ $order->id }}", "{{ $trackingCode }}", {
            format: "CODE128",
            width: 1.5,
            height: 30,
            displayValue: false,
            margin: 0
        });
        @endforeach
    </script>
</body>
</html>

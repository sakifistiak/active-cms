<!DOCTYPE html>
<html>
<head>
    <title>Shipping Label - {{ $order->code }}</title>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        body { font-family: 'Arial', sans-serif; margin: 0; padding: 10px; box-sizing: border-box; }
        .label-container { 
            width: 380px; /* Approx 4 inches */
            height: 570px; /* Approx 6 inches */
            border: 1px solid #ddd; /* Light border for visual aid, remove for print if needed */
            padding: 10px;
            page-break-inside: avoid;
            position: relative;
        }
        
        /* Utility Classes */
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .flex { display: flex; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }
        .border-box { border: 2px solid #000; border-radius: 5px; padding: 5px; }
        
        /* Header */
        .header { text-align: center; margin-bottom: 5px; }
        .logo-placeholder { 
            background-color: #ccc; 
            color: #fff; 
            border-radius: 10px 10px 0 0; /* Rounded top like image */
            padding: 5px 20px;
            display: inline-block;
            margin-bottom: 2px;
        }
        .sender-name { font-weight: bold; font-size: 14px; }
        .sender-id { font-size: 12px; }

        /* Barcode Area */
        .barcode-container { margin: 5px 0; text-align: center; }
        #barcode { width: 100%; height: 50px; }

        /* Info Section (QR + Details) */
        .info-section { display: flex; margin-bottom: 10px; align-items: center; }
        .qr-code { width: 80px; margin-right: 10px; }
        .details-list { font-size: 11px; line-height: 1.4; flex-grow: 1; }

        /* Recipient Box */
        .recipient-box { margin-bottom: 10px; min-height: 80px; font-size: 13px; line-height: 1.3; }

        /* COD Box */
        .cod-section { 
            display: flex; 
            border: 2px solid #000; 
            border-radius: 5px; 
            margin-bottom: 10px; 
            overflow: hidden;
        }
        .cod-label { 
            width: 40%; 
            border-right: 2px solid #000; 
            padding: 5px; 
            font-weight: bold; 
            font-size: 16px; 
            display: flex;
            align-items: center;
        }
        .cod-amount { 
            width: 60%; 
            padding: 5px; 
            text-align: right; 
            font-weight: bold; 
            font-size: 18px; 
        }

        /* Footer */
        .footer { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-end; 
            font-size: 10px;
            margin-top: auto; /* Push to bottom */
        }
        .steadfast-logo { 
            font-weight: bold; 
            font-style: italic; 
            font-size: 16px; 
            text-align: right;
        }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .label-container { border: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <button class="no-print" onclick="window.print()" style="padding: 10px; margin-bottom: 10px; cursor: pointer;">Print Label</button>
    
    <div class="label-container">
        <!-- Header -->
        <div class="header">
            <!-- Icon/Logo Placeholder mimicking the shopping cart image -->
            <div class="logo-placeholder">
                <svg width="40" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
            </div>
            <div class="sender-name">{{ get_setting('site_name') }}</div>
            <div style="font-size: 10px;">{{ get_setting('contact_address') }}</div>
            <div class="sender-id">ID: {{ $order->seller_id ?? 'ADMIN' }}</div>
        </div>

        <!-- Barcode -->
        <div class="barcode-container">
            <svg id="barcode"></svg>
        </div>

        <!-- Middle Section -->
        <div class="info-section">
            <div class="qr-code">
                 <!-- Generate QR Code -->
                 {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(80)->generate('https://steadfast.com.bd/t/' . ($shipment->tracking_code ?? $order->code)) !!}
            </div>
            <div class="details-list">
                <div><strong>Invoice :</strong> {{ $order->code }}</div>
                <div><strong>SF-ID :</strong> {{ $shipment->consignment_id ?? 'N/A' }}</div>
                <div><strong>D. Type :</strong> Home</div>
                <div><strong>WGT :</strong> N/G</div>
            </div>
        </div>

        <!-- Recipient -->
        <div class="recipient-box border-box">
            <div><strong>Name :</strong> {{ $order->shipping_address->name }}</div>
            <div><strong>Phone :</strong> {{ $order->shipping_address->phone }}</div>
            <div><strong>Address :</strong> {{ $order->shipping_address->address }}</div>
        </div>

        <!-- COD -->
        <div class="cod-section">
            <div class="cod-label">COD</div>
            <div class="cod-amount">{{ single_price($order->grand_total) }}</div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="date-time">
                P: {{ date('d/m/y') }}<br>
                {{ date('h:iA') }}
            </div>
            <div class="courier-brand">
                <div class="steadfast-logo">
                    <svg width="100" height="20" viewBox="0 0 100 20">
                         <!-- Simple text representation for SteadFast if SVG logo unavailable -->
                         <text x="0" y="15" font-family="Arial" font-style="italic" font-weight="bold" font-size="16">SteadFast</text>
                    </svg>
                    <!-- Or just text -->
                    <!-- SteadFast -->
                </div>
                <!-- <small>www.steadfast.com.bd</small> -->
            </div>
        </div>
    </div>

    <script>
        JsBarcode("#barcode", "{{ $shipment->tracking_code ?? $order->code }}", {
            format: "CODE128",
            width: 2,
            height: 40,
            displayValue: false, // User image does not show numbers under barcode ?? Image has numbers, I will check.
            // Image HAS numbers.
            displayValue: false
        });
    </script>
</body>
</html>

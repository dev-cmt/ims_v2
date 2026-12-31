<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Wholesale Invoice</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #1f2937;
            background: #fff;
            margin: 0;
            padding: 24px 32px;
        }

        .invoice-page {
            max-width: 820px;
            margin: 0 auto 30px auto;
            background: #fff;
        }

        .pagebreak {
            clear: both;
            page-break-after: always;
        }

        /* Header */
        .inv-header {
            width: 100%;
            display: table;
            padding-bottom: 12px;
            border-bottom: 1px solid #cbd5e1;
        }

        .inv-header-left {
            display: table-cell;
            width: 55%;
            vertical-align: top;
        }

        .store-title {
            font-size: 24px;
            font-weight: 700;
            color: #1d70b8;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.4px;
        }

        .inv-header-right {
            display: table-cell;
            width: 45%;
            vertical-align: top;
            text-align: right;
        }

        .inv-title {
            font-size: 24px;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            margin: 0 0 8px 0;
            letter-spacing: 0.5px;
        }

        .inv-no {
            font-size: 12px;
            color: #111827;
        }

        .store-phone {
            font-size: 12px;
            color: #6b7280;
            margin: 10px 0 18px 0;
        }

        /* Billing & Shipping */
        .meta-row {
            width: 100%;
            display: table;
            margin-bottom: 18px;
        }

        .meta-col-left {
            display: table-cell;
            width: 58%;
            vertical-align: top;
            line-height: 1.55;
        }

        .meta-col-right {
            display: table-cell;
            width: 42%;
            vertical-align: top;
            text-align: right;
            line-height: 1.55;
        }

        .meta-label {
            font-size: 11px;
            font-weight: 700;
            color: #111827;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .buyer-name {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }

        .meta-text {
            font-size: 12px;
            color: #6b7280;
            margin: 0;
        }

        .meta-text strong {
            color: #111827;
        }

        /* Tables */
        .inv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .inv-table thead tr {
            background-color: #2f3a45;
            color: #ffffff;
        }

        .inv-table th {
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid #2f3a45;
        }

        .inv-table td {
            padding: 9px 10px;
            font-size: 12px;
            color: #111827;
            border: 1px solid #d1d5db;
            vertical-align: middle;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .text-right {
            text-align: right;
        }

        .product-cell {
            display: table;
            width: 100%;
        }

        .product-thumb-wrap {
            display: table-cell;
            width: 44px;
            vertical-align: middle;
        }

        .product-thumb {
            width: 38px;
            height: 38px;
            object-fit: cover;
            border-radius: 3px;
            border: 1px solid #e5e7eb;
            display: block;
        }

        .product-info {
            display: table-cell;
            vertical-align: middle;
            padding-left: 8px;
        }

        .product-name {
            font-weight: 700;
            color: #111827;
            line-height: 1.35;
        }

        .product-variant {
            font-size: 11px;
            color: #6b7280;
            margin-top: 2px;
        }

        /* Totals */
        .totals-wrap {
            width: 100%;
            margin-top: 6px;
            margin-bottom: 20px;
        }

        .totals-table {
            width: 380px;
            margin-left: auto;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 3px 6px;
            font-size: 12px;
            color: #6b7280;
        }

        .totals-table td.label {
            text-align: right;
            padding-right: 18px;
            width: 60%;
        }

        .totals-table td.value {
            text-align: right;
            white-space: nowrap;
            width: 40%;
        }

        .totals-table tr.row-bold td.value {
            color: #111827;
            font-weight: 700;
        }

        .totals-table tr.row-discount td.value {
            color: #c25555;
        }

        .totals-table tr.row-grand td {
            border-top: 1px solid #cbd5e1;
            padding-top: 9px;
            font-size: 16px;
            font-weight: 700;
        }

        .totals-table tr.row-grand td.label {
            color: #374151;
        }

        .totals-table tr.row-grand td.value {
            color: #16a34a;
        }

        /* Payment History */
        .section-heading {
            font-size: 13px;
            font-weight: 700;
            color: #1f2937;
            margin: 18px 0 8px 0;
        }

        /* Signature */
        .signature-wrap {
            margin-top: 70px;
            text-align: right;
        }

        .signature-box {
            display: inline-block;
            width: 180px;
            text-align: center;
            border-top: 1px solid #9ca3af;
            padding-top: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #111827;
        }

        .invoice-note {
            margin-top: 16px;
            font-size: 12px;
            color: #374151;
        }

        @media print {
            body {
                padding: 12px 18px;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .invoice-page {
                max-width: 100%;
                margin: 0;
            }

            .inv-table thead tr {
                background-color: #2f3a45 !important;
                color: #ffffff !important;
            }

            .inv-table th {
                border-color: #2f3a45 !important;
            }
        }
    </style>
</head>

<body>
    @foreach ($data as $item)
        @php
            $payments = $item->wholesalePayments ?? collect();
            $storeName = optional($item->get_store)->name ?? 'STORE';
            $storePhone = optional($item->get_store)->phone ?? '';
            $totalVal = (float) $item->total;
            $paidVal = (float) $item->paid;
            $dueVal = (float) $item->due;
        @endphp

        <div class="invoice-page">
            <!-- Header -->
            <div class="inv-header">
                <div class="inv-header-left">
                    <h1 class="store-title">{{ $storeName }}</h1>
                </div>
                <div class="inv-header-right">
                    <div class="inv-title">INVOICE</div>
                    <div class="inv-no"><strong>Invoice #:</strong> {{ $item->invoice_no }}</div>
                </div>
            </div>

            @if ($storePhone)
                <p class="store-phone">Phone: {{ $storePhone }}</p>
            @else
                <div style="height: 16px;"></div>
            @endif

            <!-- Billed To & Shipping Details -->
            <div class="meta-row">
                <div class="meta-col-left">
                    <div class="meta-label">BILLED TO (BUYER):</div>
                    <p class="buyer-name">{{ $item->customer_name ?? '' }}</p>
                    @if ($item->customer_address)
                        <p class="meta-text">{{ $item->customer_address }}</p>
                    @endif
                    @if ($item->customer_phone)
                        <p class="meta-text">Phone: {{ $item->customer_phone }}</p>
                    @endif
                </div>
                <div class="meta-col-right">
                    <div class="meta-label">SHIPPING DETAILS:</div>
                    @if ($item->get_courier)
                        <p class="meta-text"><strong>Shipped Via:</strong> {{ $item->get_courier->name }}</p>
                    @endif
                    @if ($item->consignment_id)
                        <p class="meta-text"><strong>Consignment ID:</strong> {{ $item->consignment_id }}</p>
                    @endif
                </div>
            </div>

            <!-- Products Table -->
            <table class="inv-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 6%;">#</th>
                        <th class="text-left" style="width: 48%;">Product Description</th>
                        <th class="text-center" style="width: 12%;">Bulk Qty</th>
                        <th class="text-right" style="width: 17%;">Unit Price (BDT)</th>
                        <th class="text-right" style="width: 17%;">Total (BDT)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($item->sale_items as $index => $sale_item)
                        @php
                            $product = $sale_item->get_product;
                            $unitPrice = (float) str_replace(',', '', $sale_item->unit_price);
                            $qty = (int) $sale_item->quantity;
                            $lineTotal = $unitPrice * $qty;
                            $thumb = $product && $product->thumbnail
                                ? asset($product->thumbnail)
                                : ($product && $product->image ? asset($product->image) : '');
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                <div class="product-cell">
                                    @if ($thumb)
                                        <div class="product-thumb-wrap">
                                            <img src="{{ $thumb }}" alt="" class="product-thumb">
                                        </div>
                                    @endif
                                    <div class="product-info" style="{{ $thumb ? '' : 'padding-left:0;' }}">
                                        <div class="product-name">{{ $product->name ?? 'N/A' }}</div>
                                        @if ($sale_item->attributes)
                                            <div class="product-variant">{{ $sale_item->getAttributeNames() }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">{{ $qty }}</td>
                            <td class="text-right">{{ number_format($unitPrice, 2) }}</td>
                            <td class="text-right">{{ number_format($lineTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Totals -->
            <div class="totals-wrap">
                <table class="totals-table">
                    <tr class="row-bold">
                        <td class="label">Subtotal:</td>
                        <td class="value">{{ number_format((float) $item->sub_total, 0) }} BDT</td>
                    </tr>
                    <tr class="row-discount">
                        <td class="label">Discount :</td>
                        <td class="value">- {{ number_format((float) $item->discount, 0) }} BDT</td>
                    </tr>
                    <tr>
                        <td class="label">Shipping &amp; Cost:</td>
                        <td class="value">{{ number_format((float) $item->shipping_cost, 0) }} BDT</td>
                    </tr>
                    <tr>
                        <td class="label">Paid:</td>
                        <td class="value">{{ number_format($paidVal, 0) }} BDT</td>
                    </tr>
                    <tr>
                        <td class="label">Due:</td>
                        <td class="value">{{ number_format($dueVal, 0) }} BDT</td>
                    </tr>
                    <tr class="row-grand">
                        <td class="label">Grand Total:</td>
                        <td class="value">{{ number_format($totalVal, 2) }} BDT</td>
                    </tr>
                </table>
            </div>

            <!-- Payment History -->
            <div class="section-heading">Payment History</div>
            <table class="inv-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 6%;">#</th>
                        <th class="text-left" style="width: 22%;">Date</th>
                        <th class="text-left" style="width: 26%;">Method</th>
                        <th class="text-left" style="width: 26%;">Trx ID</th>
                        <th class="text-right" style="width: 20%;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $pIndex => $payment)
                        <tr>
                            <td class="text-center">{{ $pIndex + 1 }}</td>
                            <td>{{ $payment->payment_date ? $payment->payment_date->format('d M, Y') : '—' }}</td>
                            <td>{{ optional($payment->paymentMethod)->name ?? 'Deleted method' }}</td>
                            <td>{{ $payment->transaction_id ?: '—' }}</td>
                            <td class="text-right">{{ number_format((float) $payment->amount, 2) }} BDT</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($item->customer_note)
                <div class="invoice-note">
                    <strong>Note:</strong> {{ $item->customer_note }}
                </div>
            @endif

            <!-- Signature -->
            <div class="signature-wrap">
                <div class="signature-box">Authorized Signature</div>
            </div>
        </div>

        @if (!$loop->last)
            <div class="pagebreak"></div>
        @endif
    @endforeach

    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 300);
            window.onafterprint = function() {
                window.close();
            };
        }
    </script>
</body>

</html>

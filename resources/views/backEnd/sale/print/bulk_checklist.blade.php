<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Invoice</title>
    <style>
        @media print {
            body {
                zoom: 70%;
            }

            .pagebreak {
                clear: both;
                page-break-after: always;
            }

            .single-invoice-card {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                display: block;
            }
        }

        .single-invoice-card {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            clear: both;
        }

        body {
            font-family: sans-serif;
            font-size: 13px;
            margin: 0;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid black;
            font-size: 10px;
        }

        .invoice-table th,
        .invoice-table td {
            border: 1px solid black;
            padding: 3px 4px;
            vertical-align: top;
        }

        .product_table table {
            border: 1px solid black;
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
    </style>
</head>

<body>

    <!--------------------------------------
        List of All products in the invoice (Product-wise Stock Out Checklist)
    ------------------------------------------>
    @php
        $groupedItems = [];
        foreach ($data as $sale) {
            foreach ($sale->sale_items as $sale_item) {
                $attrNames = $sale_item->getAttributeNames();
                $sku = $sale_item->sku ?: (optional($sale_item->get_product)->sku ?? '');
                $productId = $sale_item->product_id ?: (optional($sale_item->get_product)->id ?? 0);
                $productName = optional($sale_item->get_product)->name ?? 'N/A';
                $productImage = optional($sale_item->get_product)->image ?? '';

                $key = $productId ?: $productName;

                if (!isset($groupedItems[$key])) {
                    $groupedItems[$key] = [
                        'product_id'     => $productId,
                        'name'           => $productName,
                        'image'          => $productImage,
                        'skus'           => [],
                        'variants'       => [],
                        'orders'         => [],
                        'total_quantity' => 0,
                    ];
                }

                if ($sku && !in_array($sku, $groupedItems[$key]['skus'])) {
                    $groupedItems[$key]['skus'][] = $sku;
                }

                if (!in_array($sale->invoice_no, $groupedItems[$key]['orders'])) {
                    $groupedItems[$key]['orders'][] = $sale->invoice_no;
                }

                $variantKey = $attrNames ?: ($sku ?: 'default');

                if (!isset($groupedItems[$key]['variants'][$variantKey])) {
                    $groupedItems[$key]['variants'][$variantKey] = [
                        'name'     => $attrNames,
                        'sku'      => $sku,
                        'quantity' => $sale_item->quantity,
                    ];
                } else {
                    $groupedItems[$key]['variants'][$variantKey]['quantity'] += $sale_item->quantity;
                }

                $groupedItems[$key]['total_quantity'] += $sale_item->quantity;
            }
        }
        $storeName = optional($data->first()->get_store)->name ?? 'SELLERCENTER';
    @endphp

    <div style="padding: 10px; font-family: sans-serif;">
        <div style="margin-bottom: 15px;">
            <h2 style="margin: 0; text-transform: uppercase; font-size: 24px; font-weight: bold;">{{ $storeName }}</h2>
            <p style="margin: 5px 0 0 0; font-size: 14px; font-weight: bold;">Checklist printed on: {{ date('d m Y') }}</p>
        </div>

        <div class="product_table">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid black; font-size: 13px;">
                <thead>
                    <tr style="border-bottom: 1px solid black; background-color: #f9f9f9;">
                        <th style="border-right: 1px solid black; padding: 8px; text-align: center; width: 12%;">Image</th>
                        <th style="border-right: 1px solid black; padding: 8px; text-align: left; width: 60%;">Product</th>
                        <th style="border-right: 1px solid black; padding: 8px; text-align: left; width: 18%;">Order Number</th>
                        <th style="padding: 8px; text-align: center; width: 10%;">Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($groupedItems as $item)
                        <tr style="border-bottom: 1px solid black; vertical-align: top;">
                            <td style="border-right: 1px solid black; padding: 5px; text-align: center;">
                                @if ($item['image'])
                                    <img src="{{ asset($item['image']) }}" style="max-width: 50px; max-height: 50px; object-fit: contain;" alt="">
                                @endif
                            </td>
                            <td style="border-right: 1px solid black; padding: 8px;">
                                <div style="font-weight: bold; font-size: 13px;">{{ $item['name'] }}</div>
                                @if (!empty($item['variants']))
                                    <div style="margin-top: 4px; font-size: 12px;">
                                        @foreach ($item['variants'] as $variant)
                                            @if ($variant['sku'] || $variant['name'] || count($item['variants']) > 1)
                                                <div>
                                                    @if ($variant['sku'])
                                                        <span style="color: #444;"><b>SKU:</b> {{ $variant['sku'] }}</span>
                                                    @endif
                                                    @if ($variant['name'])
                                                        @if ($variant['sku']) | @endif
                                                        <span><b>{{ $variant['name'] }}</b></span>
                                                    @endif
                                                    <b style="color: #000;">({{ $variant['quantity'] }})</b>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td style="border-right: 1px solid black; padding: 8px;">
                                @foreach ($item['orders'] as $orderNo)
                                    <div>{{ $orderNo }}</div>
                                @endforeach
                            </td>
                            <td style="padding: 8px; text-align: center; font-weight: bold; font-size: 14px;">
                                {{ $item['total_quantity'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="pagebreak"></div>

    <!--------------------------------------
        Single invoice (Side-by-side Purchase Summary & Shipping Label)
    -------------------------------------->
    @foreach ($data as $key => $item)
        <div class="single-invoice-card" style="width: 100%; border-bottom: 2px dashed #000; padding-bottom: 10px; margin-bottom: 15px; box-sizing: border-box; page-break-inside: avoid; break-inside: avoid;">
            <!-- LEFT SIDE: Purchase Summary -->
            <div style="width: 49%; float: left; padding-right: 6px; box-sizing: border-box; font-size: 11px;">
                <!-- Store Header Box -->
                <div style="border: 1px solid black; padding: 4px 6px; margin-bottom: 6px; min-height: 45px;">
                    <div style="float: left; width: 25%;">
                        @if($item->get_store && $item->get_store->logo)
                            <img src="{{ asset($item->get_store->logo) }}" style="max-width: 100%; max-height: 40px;" alt="Logo">
                        @else
                            <h3 style="margin: 0; font-size: 15px;">Logo</h3>
                        @endif
                    </div>
                    <div style="float: right; width: 73%; text-align: left;">
                        <h3 style="margin: 0; font-size: 15px; font-weight: bold;">{{ optional($item->get_store)->name ?? 'SellerCenter' }}</h3>
                        <div style="font-size: 11px; font-weight: bold;">Purchase Summary</div>
                        <div style="font-size: 10px;">{{ optional($item->get_store)->name ?? '' }} - {{ $item->invoice_no }}</div>
                    </div>
                    <div style="clear: both;"></div>
                </div>

                <!-- Order Details -->
                <div style="font-weight: bold; margin-bottom: 2px; font-size: 11px;">Order Details:</div>
                <table class="invoice-table" style="margin-bottom: 6px;">
                    <tr>
                        <td style="width: 18%; font-weight: bold;">Order ID</td>
                        <td style="width: 32%;">{{ $item->invoice_no }}</td>
                        <td style="width: 22%; font-weight: bold;">Order Date:</td>
                        <td style="width: 28%;">{{ date('d m Y', strtotime($item->created_at)) }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Invoice ID:</td>
                        <td>{{ $item->invoice_no }}</td>
                        <td style="font-weight: bold;">Paid by:</td>
                        <td>{{ $item->due > 0 ? 'COD' : 'Paid' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Deliver To:</td>
                        <td>{{ $item->customer_name ?? '' }}</td>
                        <td style="font-weight: bold;">Phone:</td>
                        <td>{{ $item->customer_phone ?? '' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Delivery Address:</td>
                        <td colspan="3">{{ $item->customer_address ?? '' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Bill To:</td>
                        <td>{{ $item->customer_name ?? '' }}</td>
                        <td style="font-weight: bold;">Phone:</td>
                        <td>{{ $item->customer_phone ?? '' }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Billing Address:</td>
                        <td colspan="3">{{ $item->customer_address ?? '' }}</td>
                    </tr>
                </table>

                <!-- Ordered Items -->
                <div style="font-weight: bold; margin-bottom: 2px; font-size: 11px;">Ordered Items:</div>
                <table class="invoice-table" style="margin-bottom: 4px;">
                    <thead>
                        <tr style="background-color: #f2f2f2;">
                            <th style="width: 5%;">#</th>
                            <th style="width: 35%;">Product Name</th>
                            <th style="width: 18%;">SKU</th>
                            <th style="width: 12%;">Size</th>
                            <th style="width: 10%;">Price</th>
                            <th style="width: 10%;">Item Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($item->sale_items as $index => $sale_item)
                            <tr>
                                <td style="text-align: center;">{{ $index + 1 }}</td>
                                <td>{{ $sale_item->quantity }} x {{ optional($sale_item->get_product)->name ?? '' }}</td>
                                <td>{{ $sale_item->sku ?: (optional($sale_item->get_product)->sku ?? '') }}</td>
                                <td>{{ $sale_item->getAttributeNames() }}</td>
                                <td style="text-align: right;">{{ number_format($sale_item->unit_price, 2) }}</td>
                                <td style="text-align: right;">{{ number_format($sale_item->unit_price * $sale_item->quantity, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Subtotal / Shipping Cost Summary Table -->
                <table style="width: 55%; float: right; border-collapse: collapse; font-size: 10px; border: 1px solid black; text-align: right;">
                    <tr>
                        <td style="padding: 2px 4px; font-weight: bold; border: 1px solid black; width: 60%;">Subtotal:</td>
                        <td style="padding: 2px 4px; border: 1px solid black;">{{ number_format($item->sub_total, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 4px; font-weight: bold; border: 1px solid black;">Shipping Cost:</td>
                        <td style="padding: 2px 4px; border: 1px solid black;">{{ number_format($item->shipping_cost, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 2px 4px; font-weight: bold; border: 1px solid black;">Voucher:</td>
                        <td style="padding: 2px 4px; border: 1px solid black;">-{{ number_format($item->discount, 2) }}</td>
                    </tr>
                    <tr style="font-weight: bold; background-color: #f9f9f9;">
                        <td style="padding: 2px 4px; border: 1px solid black;">Total:</td>
                        <td style="padding: 2px 4px; border: 1px solid black;">{{ number_format($item->total, 2) }}</td>
                    </tr>
                </table>
                <div style="clear: both;"></div>
            </div>

            <!-- RIGHT SIDE: Courier / Shipping Label -->
            <div style="width: 49%; float: right; box-sizing: border-box; font-size: 11px;">

                <!-- Tracking & Barcode Box -->
                <div style="border: 1px solid black; padding: 6px; text-align: center; margin-bottom: 6px;">
                    <img style="height: 45px; width: 90%; max-width: 280px;" class="barcode"
                        src="data:image/png;base64,{{ DNS1D::getBarcodePNG($item->invoice_no, 'C128') }}"
                        alt="barcode" />
                    <div style="font-weight: bold; font-size: 12px; margin-top: 4px;">
                        Tracking Number:{{ $item->invoice_no }}
                    </div>
                    <div style="font-weight: bold; font-size: 16px; margin-top: 4px;">
                        BD-{{ optional($item->get_courier)->name ?? 'RedX' }}
                    </div>
                </div>

                <!-- QR & Spec Grid -->
                <table style="width: 100%; border-collapse: collapse; border: 1px solid black; margin-bottom: 6px; font-size: 10px;">
                    <tr>
                        <td style="width: 30%; border-right: 1px solid black; padding: 4px; text-align: center; vertical-align: middle;">
                            <b style="font-size: 16px; color: #333;">{{ optional($item->get_courier)->name ?? 'REDX' }}</b>
                            <div style="font-size: 8px;">Delivery</div>
                        </td>
                        <td style="width: 30%; border-right: 1px solid black; padding: 4px; text-align: center; vertical-align: middle;">
                            @if (class_exists('DNS2D'))
                                <img src="data:image/png;base64,{{ DNS2D::getBarcodePNG($item->consignment_id ?: $item->invoice_no, 'QRCODE') }}" style="height: 55px; width: 55px;" alt="QR">
                            @else
                                <img src="data:image/png;base64,{{ DNS1D::getBarcodePNG($item->consignment_id ?: $item->invoice_no, 'C128') }}" style="height: 35px; width: 60px;" alt="Barcode">
                            @endif
                        </td>
                        <td style="width: 40%; padding: 0; vertical-align: top;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 9px;">
                                <tr>
                                    <td style="border-bottom: 1px solid black; padding: 2px 4px; font-weight: bold; text-align: right;">{{ $item->invoice_no }}</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom: 1px solid black; padding: 2px 4px; text-align: right;">{{ $item->weight ?? '0.5' }} KG</td>
                                </tr>
                                <tr>
                                    <td style="border-bottom: 1px solid black; padding: 2px 4px; font-weight: bold; text-align: right;">
                                        COD {{ number_format($item->total, 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 2px 4px; font-size: 8px; text-align: right;">STANDARD</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <!-- Recipient Info Box -->
                <div style="border: 1px solid black; padding: 6px; margin-bottom: 6px; min-height: 50px; font-size: 11px;">
                    <div><strong>Recipient</strong> {{ $item->customer_name ?? '' }}</div>
                    <div>{{ $item->customer_address ?? '' }}</div>
                    <div style="margin-top: 4px;"><strong>Phone:</strong>{{ $item->customer_phone ?? '' }}</div>
                </div>

                <!-- Shipper Info & Item Qty Box -->
                <table style="width: 100%; border-collapse: collapse; border: 1px solid black; font-size: 9px;">
                    <tr>
                        <td style="width: 70%; border-right: 1px solid black; padding: 4px; vertical-align: top;">
                            <div><strong>Shipper Name:</strong> {{ optional($item->get_store)->name ?? '' }}</div>
                            <div><strong>Phone:</strong> {{ optional($item->get_store)->phone ?? '' }}</div>
                            <div>{{ optional($item->get_store)->address ?? '' }}</div>
                        </td>
                        <td style="width: 30%; padding: 4px; vertical-align: top; text-align: center;">
                            <div style="border-bottom: 1px solid black; padding-bottom: 4px; font-weight: bold;">
                                Item Qty:{{ $item->sale_items->sum('quantity') }}
                            </div>
                            <div style="padding-top: 4px;">
                                OC:{{ date('d M Y', strtotime($item->created_at)) }}
                            </div>
                        </td>
                    </tr>
                </table>


                <!-- Header bar: Sales_order | marketplace -->
                @if ($item->customer_note)
                <table style="width: 100%; border-collapse: collapse; border: 1px solid black; font-size: 10px; font-weight: bold; margin-top: 6px;">
                    <tr>
                        <td style="padding: 4px;">Note: <span style="color:red;">{{ $item->customer_note ?? '' }}</span></td>
                    </tr>
                </table>
                @endif
            </div>

            <div style="clear: both;"></div>
        </div>

    @endforeach

    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print()
            }, 500);
            window.onafterprint = function() {
                window.close();
            };
        }
    </script>
</body>

</html>

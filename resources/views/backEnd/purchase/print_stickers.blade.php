<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticker Print â€” {{ $purchase->memo_number ?? ('PUR-' . $purchase->id) }}</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Noto Sans Bengali", "SolaimanLipi", "Vrinda", Arial, sans-serif;
            background: #f3f4f6;
        }

        /* â”€â”€ No-print toolbar â”€â”€ */
        .no-print-bar {
            position: sticky;
            top: 0;
            z-index: 99;
            background: #1e293b;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 20px;
            gap: 12px;
            flex-wrap: wrap;
        }
        .no-print-bar .info { font-size: 13px; color: #94a3b8; }
        .no-print-bar .info strong { color: #f1f5f9; }
        .btn-print {
            background: #f59e0b;
            color: #1e293b;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-print:hover { background: #d97706; }
        .btn-back {
            color: #94a3b8;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-back:hover { color: #f1f5f9; }

        /* â”€â”€ Sheet wrapper â”€â”€ */
        .sheet-wrapper {
            padding: 30px 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0;
        }

        /* â”€â”€ Single Sticker: 3in Ã— 1in â”€â”€ */
        .qr-sticker {
            width: 3in;
            height: 1in;
            border: 1px dashed #9ca3af;
            background: #fff;
            display: flex;
            flex-direction: row;
            align-items: center;
            padding: 4px 6px;
            gap: 6px;
            overflow: hidden;
            position: relative;
        }

        /* â”€â”€ QR Area â”€â”€ */
        .qr-col {
            flex-shrink: 0;
            width: 0.75in;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .qr-col img {
            width: 0.62in;
            height: 0.62in;
            display: block;
        }
        .qr-label {
            font-size: 4.5pt;
            color: #374151;
            margin-top: 2px;
            line-height: 1;
        }

        /* â”€â”€ Info Area â”€â”€ */
        .info-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
            padding: 3px 0;
            overflow: hidden;
        }

        .brand-line {
            font-size: 6pt;
            font-weight: 800;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-name {
            font-family: "Noto Sans Bengali", "SolaimanLipi", "Vrinda", Arial, sans-serif;
            font-size: 7.5pt;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .meta-row {
            display: flex;
            flex-direction: column;
            gap: 1px;
        }
        .meta-item {
            font-size: 5pt;
            color: #374151;
            display: flex;
            align-items: center;
            gap: 3px;
        }
        .meta-item .lbl {
            font-weight: 700;
            color: #6b7280;
            min-width: 28px;
        }

        .sticker-code-line {
            font-size: 6pt;
            font-weight: 800;
            font-family: 'Courier New', monospace;
            color: #000;
            letter-spacing: 0.5px;
        }

        /* â”€â”€ Barcode â”€â”€ */
        .barcode-wrap {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 22px;
            overflow: hidden;
        }
        .barcode-wrap img {
            height: 20px;
            width: auto;
            max-width: 100%;
            display: block;
        }

        /* â”€â”€ PRINT STYLES â”€â”€ */
        @media print {
            @page {
                size: 3in 1in;
                margin: 0 !important;
            }

            html, body {
                background: #fff;
                width: 3in;
                margin: 0 !important;
                padding: 0 !important;
            }

            .no-print-bar { display: none !important; }

            .sheet-wrapper {
                padding: 0 !important;
                display: block !important;
                width: 3in !important;
            }

            .qr-sticker {
                border: none !important;
                page-break-after: always;
                page-break-inside: avoid;
                width: 3in !important;
                height: 1in !important;
                margin: 0 !important;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

    {{--  Sticker Sheet --}}
    <div class="sheet-wrapper">

        @if($batches->isEmpty())
            <div style="padding: 60px; text-align:center; color:#6b7280; font-size:14px;">
                No sticker batches found for this purchase.
            </div>
        @else

            @foreach($batches as $batch)
                @php
                    $product   = optional($batch->purchaseItem)->get_product;
                    $productName = $product ? $product->name : ($batch->item_code ?? 'Product');

                    /* QR Code â€” encode the sticker_code */
                    $qrPng = DNS2D::getBarcodePNG(
                        $batch->sticker_code,
                        'QRCODE',
                        4, 4
                    );

                    /* Barcode â€” CODE 128 on sticker_code */
                    $barPng = DNS1D::getBarcodePNG(
                        $batch->sticker_code,
                        'C128',
                        3, 80,
                        [0, 0, 0],
                        false
                    );

                    $currency = $setting->currency_sign ?? 'à§³';
                    $purchaseCost = optional($batch->purchaseItem)->purchase_cost;
                @endphp

                <div class="qr-sticker">

                    {{-- QR Column --}}
                    <div class="qr-col">
                        <img src="data:image/png;base64,{{ $qrPng }}" alt="QR">
                        <span class="qr-label">Scan to verify</span>
                    </div>

                    {{-- Info Column --}}
                    <div class="info-col">

                        {{-- <div class="brand-line">
                            {{ $setting->company_name ?? 'Company' }}
                        </div> --}}

                        <div class="product-name" title="{{ $productName }}">
                            {{ Str::limit($productName, 28) }}
                        </div>

                        <div class="meta-row">
                            @if($batch->item_code)
                                <div class="meta-item">
                                    <span class="lbl">CODE:</span>
                                    <span>{{ $batch->item_code }}</span>
                                </div>
                            @endif
                            @if($purchaseCost)
                                <div class="meta-item">
                                    <span class="lbl">COST:</span>
                                    <span>{{ $currency }}{{ number_format($purchaseCost, 2) }}</span>
                                </div>
                            @endif
                            <div class="meta-item">
                                <span class="lbl">INV:</span>
                                <span>{{ $purchase->memo_number ?? ('PUR-' . $purchase->id) }}</span>
                            </div>
                        </div>

                        <div class="sticker-code-line">{{ $batch->sticker_code }}</div>

                        <div class="barcode-wrap">
                            <img src="data:image/png;base64,{{ $barPng }}" alt="{{ $batch->sticker_code }}">
                        </div>

                    </div>
                </div>

            @endforeach

        @endif

    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 600);
        });

        window.onafterprint = function () {
            window.location.href = "{{ route('purchase.index') }}";
        };
    </script>
</body>
</html>

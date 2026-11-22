@extends('backEnd.layouts.master')

@section('title')
    Sales Handover Report
@endsection

@section('css')
    <style>
        .invoice-pill {
            font-family: monospace;
            font-weight: 700;
            font-size: 0.88rem;
            color: #334155;
            background: #f1f5f9;
            padding: 3px 8px;
            border-radius: 4px;
        }
        .combo-box {
            background-color: #fffdf5;
            border-left: 3px solid #f59e0b;
            padding: 6px 10px;
            border-radius: 0 6px 6px 0;
            margin-top: 4px;
        }
        .combo-item-row {
            font-size: 0.83rem;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 3px;
        }
        .product-item-row {
            font-size: 0.86rem;
            padding: 4px 0;
        }
        .table > tbody > tr > td {
            vertical-align: middle;
        }
        /* Coloured status badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        .status-0  { background:#fef3c7; color:#92400e; border:1px solid #fde68a; }
        .status-1  { background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe; }
        .status-2  { background:#fde8d8; color:#9a3412; border:1px solid #fed7aa; }
        .status-3  { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
        .status-4  { background:#e0e7ff; color:#3730a3; border:1px solid #c7d2fe; }
        .status-5  { background:#fdf2f8; color:#9d174d; border:1px solid #fbcfe8; }
        .status-6  { background:#ede9fe; color:#5b21b6; border:1px solid #ddd6fe; }
        .status-7  { background:#cffafe; color:#155e75; border:1px solid #a5f3fc; }
        .status-8  { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
        .status-9  { background:#bbf7d0; color:#14532d; border:1px solid #4ade80; }
        .status-10 { background:#fef9c3; color:#713f12; border:1px solid #fef08a; }
        .status-11 { background:#ffe4e6; color:#9f1239; border:1px solid #fecdd3; }
        .status-12 { background:#dcfce7; color:#14532d; border:1px solid #86efac; }
        .status-13 { background:#fdf4ff; color:#7e22ce; border:1px solid #e9d5ff; }
    </style>
@endsection

@section('body')
    @php
        /* ── Sale status map (value => [label, icon]) ── */
        $statusMap = [
            0  => ['label' => 'Pending',          'icon' => 'ri-time-line'],
            1  => ['label' => 'Confirmed',         'icon' => 'ri-checkbox-circle-line'],
            2  => ['label' => 'Hold',              'icon' => 'ri-pause-circle-line'],
            3  => ['label' => 'Cancelled',         'icon' => 'ri-close-circle-line'],
            4  => ['label' => 'Print',             'icon' => 'ri-printer-line'],
            5  => ['label' => 'Stockout',          'icon' => 'ri-error-warning-line'],
            6  => ['label' => 'Packaged',          'icon' => 'ri-boxing-line'],
            7  => ['label' => 'Courier Entry',     'icon' => 'ri-file-list-3-line'],
            8  => ['label' => 'On Delivery',       'icon' => 'ri-truck-line'],
            9  => ['label' => 'Delivered',         'icon' => 'ri-check-double-line'],
            10 => ['label' => 'Partial Delivered', 'icon' => 'ri-map-pin-line'],
            11 => ['label' => 'Return',            'icon' => 'ri-arrow-go-back-line'],
            12 => ['label' => 'Return Received',   'icon' => 'ri-inbox-archive-line'],
            13 => ['label' => 'Exchange',          'icon' => 'ri-refresh-line'],
        ];
    @endphp

    <div class="card custom-card shadow-sm border-0">
        <!-- Card Header -->
        <div class="card-header justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <div class="card-title">
                    Sales Handover Report
                </div>
                <span class="badge bg-primary-subtle text-primary fw-semibold px-2">Total: {{ $sales->count() }}</span>
                @if(!empty($dateRange))
                    <span class="badge bg-info-subtle text-info fw-medium px-2">
                        <i class="ri-calendar-line me-1"></i>{{ $dateRange }}
                    </span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="position-relative">
                    <input type="text" id="tableSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Search invoice, customer, product...">
                </div>
                <a href="{{ url()->previous() }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1">
                    <i class="ri-arrow-left-line"></i> Back
                </a>
            </div>
        </div>

        <!-- Card Body -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="myTable" class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" width="4%">SL</th>
                            <th width="18%">Invoice & Courier</th>
                            <th width="22%">Customer Details</th>
                            <th width="38%">Products / Combo Breakdown</th>
                            <th width="10%" class="text-end">Total Amount</th>
                            <th width="8%" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $key => $row)
                            @php
                                $sale = $row->get_sale ?? null;
                            @endphp
                            @if($sale)
                                <tr>
                                    <!-- SL -->
                                    <td class="text-center fw-bold text-muted">{{ $key + 1 }}</td>

                                    <!-- Invoice & Courier -->
                                    <td>
                                        <div class="mb-1">
                                            <span class="invoice-pill">{{ $sale->invoice_no ?? 'N/A' }}</span>
                                        </div>
                                        <div class="small text-muted mb-1">
                                            <i class="ri-time-line"></i> {{ $sale->created_at ? date('d M Y, h:i A', strtotime($sale->created_at)) : 'N/A' }}
                                        </div>
                                        <div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="ri-truck-line me-1"></i>{{ $sale->get_courier->name ?? 'N/A' }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Customer Details -->
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $sale->customer_name ?? 'N/A' }}</div>
                                        <div class="small text-muted"><i class="ri-phone-line text-secondary"></i> {{ $sale->customer_phone ?? 'N/A' }}</div>
                                        @if(!empty($sale->customer_address))
                                            <div class="small text-muted text-truncate" style="max-width: 220px;" title="{{ $sale->customer_address }}">
                                                <i class="ri-map-pin-line text-secondary"></i> {{ $sale->customer_address }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Products & Combo Items -->
                                    <td>
                                        @if ($sale->sale_items && $sale->sale_items->count() > 0)
                                            @foreach ($sale->sale_items as $item)
                                                @php
                                                    $product = $item->get_product ?? null;
                                                    $hasComboRelation = ($item->comboProducts && $item->comboProducts->count() > 0);
                                                    $hasComboJson = ($product && !empty($product->combo_products));
                                                    $isCombo = ($product && $product->isCombo()) || $hasComboRelation || $hasComboJson;
                                                @endphp

                                                <div class="product-item-row border-bottom border-light pb-2 mb-2 last-border-none">
                                                    @if($isCombo)
                                                        {{-- Combo Main Header --}}
                                                        <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                                            <i class="ri-checkbox-circle-fill text-warning fs-6"></i>
                                                            <span class="fw-bold text-dark">{{ $product->name ?? 'Combo Product' }}</span>
                                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                                <i class="ri-stack-line me-1"></i>Combo Pack
                                                            </span>
                                                            <span class="badge bg-light text-dark border">
                                                                Qty: {{ $item->quantity ?? 1 }}
                                                            </span>
                                                        </div>

                                                        {{-- Combo Component Items --}}
                                                        <div class="combo-box ms-2">
                                                            <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                                                Included Combo Items:
                                                            </div>

                                                            @if($hasComboRelation)
                                                                @foreach($item->comboProducts as $comboChild)
                                                                    @php
                                                                        $cProd = $comboChild->get_product ?? \App\Models\Product::find($comboChild->product_id);
                                                                        $cName = $cProd ? ($cProd->parent->name ?? $cProd->name) : 'Item #' . $comboChild->product_id;
                                                                        $cStockOut = ($cProd && $cProd->stock_out > 0) ? (int)$cProd->stock_out : 1;
                                                                        $cQty  = (int)($comboChild->quantity ?? 1) * (int)($item->quantity ?? 1) * $cStockOut;
                                                                    @endphp
                                                                    <div class="combo-item-row">
                                                                        <i class="ri-corner-down-right-line text-warning"></i>
                                                                        <span class="fw-semibold text-dark">{{ $cName }}</span>
                                                                        <span class="badge bg-light text-dark border px-1 py-0">Qty: {{ $cQty }}</span>
                                                                    </div>
                                                                @endforeach
                                                            @elseif($hasComboJson)
                                                                @php
                                                                    $comboIds = is_array($product->combo_products) ? $product->combo_products : json_decode($product->combo_products, true);
                                                                @endphp
                                                                @if(is_array($comboIds) && count($comboIds))
                                                                    @foreach(\App\Models\Product::whereIn('id', $comboIds)->get() as $cProd)
                                                                        @php
                                                                            $cStockOut = (!empty($cProd->stock_out) && $cProd->stock_out > 0) ? (int)$cProd->stock_out : 1;
                                                                            $cQty = (int)($item->quantity ?? 1) * $cStockOut;
                                                                        @endphp
                                                                        <div class="combo-item-row">
                                                                            <i class="ri-corner-down-right-line text-warning"></i>
                                                                            <span class="fw-semibold text-dark">{{ $cProd->parent->name ?? $cProd->name }}</span>
                                                                            <span class="badge bg-light text-dark border px-1 py-0">Qty: {{ $cQty }}</span>
                                                                        </div>
                                                                    @endforeach
                                                                @endif
                                                            @endif
                                                        </div>
                                                    @else
                                                        {{-- Regular Product / Variant --}}
                                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                                            <i class="ri-checkbox-circle-fill text-success fs-6"></i>
                                                            <span class="fw-semibold text-dark">
                                                                {{ $product ? ($product->parent->name ?? $product->name) : 'Product #' . $item->product_id }}
                                                            </span>

                                                            @if($product && $product->parent_id)
                                                                <span class="badge bg-info-subtle text-info border border-info-subtle">Variant</span>
                                                            @endif

                                                            <span class="badge bg-light text-dark border">
                                                                Qty: {{ (int)($item->quantity ?? 1) * (int)(!empty($item->item_out) && $item->item_out > 0 ? $item->item_out : 1) }}
                                                            </span>
                                                        </div>

                                                        @if(!empty($item->attributes))
                                                            <div class="small text-muted ms-4 mt-1">
                                                                <i class="ri-price-tag-3-line me-1"></i>
                                                                {{ method_exists($item, 'getAttributeNames') ? $item->getAttributeNames() : '' }}
                                                            </div>
                                                        @endif
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="text-muted">No Products</span>
                                        @endif
                                    </td>

                                    <!-- Total Amount -->
                                    <td class="text-end fw-bold text-dark">
                                        TK {{ number_format($sale->total ?? 0, 2) }}
                                    </td>

                                    <!-- Status -->
                                    <td class="text-center">
                                        @php
                                            $statusVal  = (int) $sale->status;
                                            $statusInfo = $statusMap[$statusVal] ?? ['label' => 'Status #' . $statusVal, 'icon' => 'ri-question-line'];
                                        @endphp
                                        <span class="status-badge status-{{ $statusVal }}">
                                            <i class="{{ $statusInfo['icon'] }}"></i>
                                            {{ $statusInfo['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-danger py-4">
                                    <i class="ri-inbox-line fs-2 d-block mb-1"></i> No Sales Handover Records Found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            // Live table search
            $('#tableSearch').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('#myTable tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
        });
    </script>
@endsection

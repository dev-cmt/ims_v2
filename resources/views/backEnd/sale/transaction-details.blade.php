@extends('backEnd.layouts.master')

@section('title')
    Sale Activity Details #{{ $invoiceId ?? '' }}
@endsection

@php
    $changes = $data['changes'] ?? null;
    $isDiffFormat = !is_null($changes);
    $fields = $changes['fields'] ?? [];
    $items = $changes['items'] ?? [];
    $addedItems = $items['added'] ?? [];
    $removedItems = $items['removed'] ?? [];
    $modifiedItems = $items['modified'] ?? [];

    $fieldLabels = [
        'customer_name'    => 'Customer Name',
        'customer_phone'   => 'Customer Phone',
        'customer_address' => 'Customer Address',
        'customer_note'    => 'Customer Note',
        'staff_note'       => 'Staff Note',
        'source'           => 'Source',
        'date'             => 'Date',
        'status'           => 'Status',
        'status_reason'    => 'Status Reason',
        'store_id'         => 'Store',
        'courier_id'       => 'Courier',
        'shipping_cost'    => 'Shipping Cost',
        'shipping_method'  => 'Shipping Method',
        'discount'         => 'Discount',
        'sub_total'        => 'Sub Total',
        'total'            => 'Total',
        'paid'             => 'Paid',
        'due'              => 'Due',
        'payment_method'   => 'Payment Method',
        'assigned_to'      => 'Assigned User',
    ];

    $userModel = $transaction->user_type ?? null;
    $user = $transaction->user ?? null;
    $userName = $user ? $user->name : ($userModel && class_exists($userModel) ? ($userModel::find($transaction->user_id)->name ?? 'User #' . $transaction->user_id) : 'System');
@endphp

@section('css')
<style>
    .diff-old-val {
        background-color: #fee2e2;
        color: #991b1b;
        padding: 4px 8px;
        border-radius: 4px;
        font-weight: 500;
        display: inline-block;
        border: 1px solid #fca5a5;
    }
    .diff-new-val {
        background-color: #dcfce7;
        color: #166534;
        padding: 4px 8px;
        border-radius: 4px;
        font-weight: 500;
        display: inline-block;
        border: 1px solid #86efac;
    }
</style>
@endsection

@section('body')
<div class="card custom-card">
    <div class="card-header justify-content-between align-items-center">
        <div class="card-title mb-0">
            <i class="ti ti-history text-warning me-1"></i> Transaction Log Details — Invoice #<span class="text-primary">{{ $invoiceId }}</span>
        </div>
        <a href="{{ route('sale.index') }}" class="btn btn-dark btn-sm">
            <i class="ti ti-arrow-left me-1"></i> Back to Sales
        </a>
    </div>

    <div class="card-body">
        <!-- Overview Banner -->
        <div class="p-3 mb-4 rounded bg-light border">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <span class="text-muted d-block fs-12">Action:</span>
                    <span class="badge bg-primary fs-13">{{ ucfirst($transaction->action ?? 'Update') }}</span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block fs-12">Performed By:</span>
                    <strong class="text-dark"><i class="ti ti-user me-1"></i>{{ $userName }}</strong>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block fs-12">Timestamp:</span>
                    <strong class="text-dark"><i class="ti ti-clock me-1"></i>{{ $transaction->created_at ? $transaction->created_at->format('d M, Y h:i:s A') : '---' }}</strong>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block fs-12">Log Message:</span>
                    <span class="text-secondary fw-semibold">{{ $data['message'] ?? 'No message' }}</span>
                </div>
            </div>
        </div>

        @if($isDiffFormat)
            <!-- OPTIMIZED DIFF FORMAT -->
            <div class="row g-4">
                <!-- Changed Fields Table -->
                <div class="col-12">
                    <div class="card shadow-none border">
                        <div class="card-header bg-light py-2">
                            <h6 class="mb-0 fw-bold"><i class="ti ti-adjustments-horizontal text-primary me-1"></i> Changed Order Fields</h6>
                        </div>
                        <div class="card-body p-0">
                            @if(!empty($fields) && count($fields) > 0)
                                <div class="table-responsive">
                                    <table class="table table-hover table-bordered mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 25%;">Field</th>
                                                <th style="width: 37.5%;" class="text-danger"><i class="ti ti-minus me-1"></i> Old Value</th>
                                                <th style="width: 37.5%;" class="text-success"><i class="ti ti-plus me-1"></i> New Value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($fields as $fieldName => $diff)
                                                @if(is_array($diff))
                                                    @php
                                                        $label = $diff['label'] ?? ($fieldLabels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName)));
                                                        $oldVal = $diff['old'] ?? 'Empty';
                                                        $newVal = $diff['new'] ?? 'Empty';
                                                    @endphp
                                                    <tr>
                                                        <td class="fw-bold text-dark">{{ $label }}</td>
                                                        <td><span class="diff-old-val">{{ $oldVal }}</span></td>
                                                        <td><span class="diff-new-val">{{ $newVal }}</span></td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="p-3 text-center text-muted">
                                    <i class="ti ti-check text-success me-1"></i> No order fields were modified in this transaction.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Product Item Changes -->
                <div class="col-12">
                    <div class="card shadow-none border">
                        <div class="card-header bg-light py-2">
                            <h6 class="mb-0 fw-bold"><i class="ti ti-box text-success me-1"></i> Product / Item Changes</h6>
                        </div>
                        <div class="card-body">
                            @php
                                $hasItemChanges = !empty($addedItems) || !empty($removedItems) || !empty($modifiedItems);
                            @endphp

                            @if($hasItemChanges)
                                <!-- Added Items -->
                                @if(!empty($addedItems))
                                    <div class="mb-3">
                                        <h6 class="text-success fw-bold"><i class="ti ti-circle-plus me-1"></i> Added Products ({{ count($addedItems) }})</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered align-middle">
                                                <thead class="table-success text-success">
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Attributes</th>
                                                        <th class="text-center">Quantity</th>
                                                        <th class="text-end">Unit Price</th>
                                                        <th class="text-end">Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($addedItems as $item)
                                                        @php
                                                            $pName = $item['name'] ?? ($item['product_name'] ?? 'Product');
                                                            $pAttr = $item['attr'] ?? ($item['attribute_names'] ?? '');
                                                            $pQty = (int)($item['qty'] ?? ($item['quantity'] ?? 1));
                                                            $pPrice = (float)($item['price'] ?? ($item['unit_price'] ?? 0));
                                                        @endphp
                                                        <tr>
                                                            <td class="fw-semibold">{{ $pName }}</td>
                                                            <td><span class="text-muted">{{ $pAttr ?: 'None' }}</span></td>
                                                            <td class="text-center"><span class="badge bg-success">+{{ $pQty }}</span></td>
                                                            <td class="text-end">{{ number_format($pPrice, 2) }}</td>
                                                            <td class="text-end fw-bold">{{ number_format($pQty * $pPrice, 2) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                <!-- Removed Items -->
                                @if(!empty($removedItems))
                                    <div class="mb-3">
                                        <h6 class="text-danger fw-bold"><i class="ti ti-circle-minus me-1"></i> Removed Products ({{ count($removedItems) }})</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered align-middle">
                                                <thead class="table-danger text-danger">
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Attributes</th>
                                                        <th class="text-center">Quantity</th>
                                                        <th class="text-end">Unit Price</th>
                                                        <th class="text-end">Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($removedItems as $item)
                                                        @php
                                                            $pName = $item['name'] ?? ($item['product_name'] ?? 'Product');
                                                            $pAttr = $item['attr'] ?? ($item['attribute_names'] ?? '');
                                                            $pQty = (int)($item['qty'] ?? ($item['quantity'] ?? 1));
                                                            $pPrice = (float)($item['price'] ?? ($item['unit_price'] ?? 0));
                                                        @endphp
                                                        <tr>
                                                            <td class="fw-semibold">{{ $pName }}</td>
                                                            <td><span class="text-muted">{{ $pAttr ?: 'None' }}</span></td>
                                                            <td class="text-center"><span class="badge bg-danger">-{{ $pQty }}</span></td>
                                                            <td class="text-end">{{ number_format($pPrice, 2) }}</td>
                                                            <td class="text-end fw-bold">{{ number_format($pQty * $pPrice, 2) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                <!-- Modified Items -->
                                @if(!empty($modifiedItems))
                                    <div class="mb-3">
                                        <h6 class="text-primary fw-bold"><i class="ti ti-edit me-1"></i> Modified Products ({{ count($modifiedItems) }})</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered align-middle">
                                                <thead class="table-primary text-primary">
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Attributes</th>
                                                        <th class="text-center">Quantity Change</th>
                                                        <th class="text-end">Price Change</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($modifiedItems as $item)
                                                        @php
                                                            $pName = $item['name'] ?? ($item['product_name'] ?? 'Product');
                                                            $pAttr = $item['attr'] ?? ($item['attribute_names'] ?? '');
                                                            $oldQty = $item['old_qty'] ?? ($item['old_quantity'] ?? null);
                                                            $newQty = $item['new_qty'] ?? ($item['new_quantity'] ?? null);
                                                            $oldPrice = $item['old_price'] ?? ($item['old_unit_price'] ?? null);
                                                            $newPrice = $item['new_price'] ?? ($item['new_unit_price'] ?? null);
                                                        @endphp
                                                        <tr>
                                                            <td class="fw-semibold">{{ $pName }}</td>
                                                            <td><span class="text-muted">{{ $pAttr ?: 'None' }}</span></td>
                                                            <td class="text-center">
                                                                @if(!is_null($oldQty) && !is_null($newQty) && $oldQty != $newQty)
                                                                    <span class="diff-old-val">{{ $oldQty }}</span>
                                                                    <i class="ti ti-arrow-right mx-1 text-muted"></i>
                                                                    <span class="diff-new-val">{{ $newQty }}</span>
                                                                @else
                                                                    <span class="badge bg-light text-dark">{{ $newQty ?? 'Unchanged' }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-end">
                                                                @if(!is_null($oldPrice) && !is_null($newPrice) && $oldPrice != $newPrice)
                                                                    <span class="diff-old-val">{{ number_format($oldPrice, 2) }}</span>
                                                                    <i class="ti ti-arrow-right mx-1 text-muted"></i>
                                                                    <span class="diff-new-val">{{ number_format($newPrice, 2) }}</span>
                                                                @else
                                                                    <span class="badge bg-light text-dark">{{ !is_null($newPrice) ? number_format($newPrice, 2) : 'Unchanged' }}</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="text-center text-muted py-2">
                                    <i class="ti ti-check text-success me-1"></i> No product item additions, removals, or quantity/price changes.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        @else
            <!-- LEGACY FORMAT FALLBACK (For older database records) -->
            @php
                $fieldsToShow = [
                    'source', 'invoice_no', 'date', 'discount', 'shipping_cost',
                    'sub_total', 'total', 'paid', 'due', 'customer_name',
                    'customer_phone', 'customer_address', 'status',
                ];

                $statusLabels = [
                    0  => 'Pending', 1  => 'Confirmed', 2  => 'Hold', 3  => 'Canceled',
                    4  => 'Print', 5  => 'Stock out', 6  => 'Packaged', 7  => 'Courier Entry',
                    8  => 'On Delivery', 9  => 'Delivered', 10 => 'Partial Delivered',
                    11 => 'Return', 12 => 'Return Received', 13 => 'Exchange',
                ];

                $old = $data['before'] ?? [];
                $new = $data['after'] ?? [];
                $oldProducts = is_array($old) ? ($old['sale_items'] ?? []) : [];
                $newProducts = is_array($new) ? ($new['sale_items'] ?? []) : [];
            @endphp

            <div class="alert alert-info py-2 fs-12 mb-3">
                <i class="ti ti-info-circle me-1"></i> Showing legacy full snapshot recorded in previous version.
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card shadow-none border h-100">
                        <div class="p-2 bg-danger-subtle fw-bold text-danger border-bottom">
                            <i class="ti ti-clock-history me-1"></i> Old Data Snapshot
                        </div>
                        <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                            @if(is_array($old))
                                <table class="table table-sm table-bordered mb-3">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Product Name</th>
                                            <th>Qty</th>
                                            <th>Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($oldProducts as $item)
                                            <tr>
                                                <td>{{ $item['get_product']['name'] ?? ('Product #' . ($item['product_id'] ?? '')) }}</td>
                                                <td>{{ $item['quantity'] ?? 0 }}</td>
                                                <td>{{ number_format($item['unit_price'] ?? 0, 2) }}</td>
                                                <td>{{ number_format(($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0), 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center text-muted">No items</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <table class="table table-sm table-bordered table-striped">
                                    @foreach($fieldsToShow as $key)
                                        @if(isset($old[$key]))
                                            <tr>
                                                <td class="fw-bold">{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                                <td>{{ $key === 'status' ? ($statusLabels[$old[$key]] ?? $old[$key]) : $old[$key] }}</td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </table>
                            @else
                                <p class="text-muted">{{ is_string($old) ? $old : 'N/A' }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card shadow-none border h-100">
                        <div class="p-2 bg-success-subtle fw-bold text-success border-bottom">
                            <i class="ti ti-check me-1"></i> New Data Snapshot
                        </div>
                        <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                            @if(is_array($new))
                                <table class="table table-sm table-bordered mb-3">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Product Name</th>
                                            <th>Qty</th>
                                            <th>Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($newProducts as $item)
                                            <tr>
                                                <td>{{ $item['get_product']['name'] ?? ('Product #' . ($item['product_id'] ?? '')) }}</td>
                                                <td>{{ $item['quantity'] ?? 0 }}</td>
                                                <td>{{ number_format($item['unit_price'] ?? 0, 2) }}</td>
                                                <td>{{ number_format(($item['quantity'] ?? 0) * ($item['unit_price'] ?? 0), 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center text-muted">No items</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <table class="table table-sm table-bordered table-striped">
                                    @foreach($fieldsToShow as $key)
                                        @if(isset($new[$key]))
                                            <tr>
                                                <td class="fw-bold">{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                                <td>{{ $key === 'status' ? ($statusLabels[$new[$key]] ?? $new[$key]) : $new[$key] }}</td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </table>
                            @else
                                <p class="text-muted">{{ is_string($new) ? $new : 'N/A' }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
@endsection

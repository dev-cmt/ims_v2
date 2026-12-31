@extends('backEnd.layouts.master')
@section('title')
    Edit
@endsection

@section('css')
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
    <style>
        .pathao_block {
            display: none;
        }
        .sale-combo-header { display: flex; align-items: center; gap: .5rem; }
        .sale-combo-image { width: 54px; height: 54px; object-fit: cover; border: 1px solid #e5e7eb; border-radius: .5rem; }
        .sale-combo-list { display: grid; gap: .5rem; margin-top: .75rem; }
        .sale-combo-item { display: flex; align-items: flex-start; gap: .75rem; padding: .5rem .65rem; border: 1px solid #d7e2f0; border-radius: .5rem; }
        .sale-combo-item-details { flex: 1; min-width: 0; }
        .sale-combo-item-title { display: flex; align-items: center; gap: .5rem; padding-bottom: .4rem; border-bottom: 1px solid #e5edf6; }
        .sale-combo-attribute { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-top: .45rem; }
        .sale-combo-options { display: flex; flex-wrap: wrap; gap: .35rem; }
        .sale-combo-options .btn { margin: 0; }
        .sale-combo-qty { width: 70px; flex: 0 0 70px; }
    </style>
@endsection
@php
    $sale = $data['sale'] ?? [];
    $products = $data['products'] ?? [];
    $couriers = $data['couriers'] ?? [];
    $employees = $data['employees'] ?? [];
    $wholesale_customers = $data['wholesale_customers'] ?? [];

    $sources = [
        'direct',
        'incomplete',
        'whatsapp',
        'page',
        'call',
        'instagram',
        'office sale',
    ];

    $cancel_reasons = [
        'Number off',
        'Did not received the call',
        'Wrong order',
        'Duplicate order',
        'Fake order',
    ];
    $role = \Illuminate\Support\Facades\Auth::guard('web')->user();
@endphp
@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Sale Edit
            </div>
            <div class="prism-toggle">
                <a href="{{ route('sale.view',$sale->id) }}" type="button" class="btn btn-sm btn-primary">View</a>
                <a href="{{ route('sale.index') }}" type="button" class="btn btn-sm btn-danger"><i class="ti ti-chevron-left"></i>Back</a>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('sale.update',$sale->id) }}" id="add_form" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" value="{{$sale->id}}">
                <input type="hidden" name="prev_url" value="{{url()->previous()}}">
                <input type="hidden" name="is_wholesale" id="is_wholesale_input" value="{{ $sale->is_wholesale ? 1 : 0 }}">
                <div class="row">
                    <div class="col-md-7 col-12">
                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt d-flex justify-content-between align-items-center">
                                <b>Product &amp; Summary</b>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="form-check form-switch mb-0" for="wholesale_toggle">
                                        <input class="form-check-input" type="checkbox" id="wholesale_toggle" role="switch" {{ $sale->is_wholesale ? 'checked' : '' }}>
                                        <span class="form-check-label fw-semibold text-warning"><i class="ti ti-building-store me-1"></i>Wholesale Sale</span>
                                    </label>
                                </div>
                            </div>

                            <div class="card-body">
                                {{-- Product Select --}}
                                <div class="mb-3">
                                    <select id="product-select" class="form-select select2">
                                        <option value="">--Select Product--</option>
                                        @foreach($products as $product)
                                            @php
                                                $isComboOption = ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) || !empty($product->combo_products);
                                                $comboHasVarOption = $isComboOption && $product->get_combo_products->contains(fn($c) => $c->product && (!empty($c->product->has_variant) || $c->product->get_product_attributes->isNotEmpty()));
                                            @endphp
                                            <option value="{{ $product->id }}">{{ $product->name }}{{ $isComboOption ? ($comboHasVarOption ? ' [Combo - Variant]' : ' [Combo]') : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Product Table --}}
                                <div class="table-responsive mb-md-3 mb-2">
                                    <table class="table table-bordered">
                                        <thead>
                                        <tr>
                                            <th>Product(s)</th>
                                            <th>Qty</th>
                                            <th>U. Price</th>
                                            <th>Amount</th>
                                            <th width="1%"></th>
                                        </tr>
                                        </thead>
                                        <tbody id="product-put">
                                            @forelse($sale->sale_items as $index => $sale_item)
                                                @php
                                                    $product = $sale_item->get_product;
                                                    $price = $sale_item->unit_price;
                                                    $assignedIds = json_decode($sale_item->attributes ?? '[]', true);
                                                @endphp

                                                @if($product)
                                                    @php
                                                        $comboChildren = collect();
                                                        $hasComboVariant = false;
                                                        $comboFromRel = $product->get_combo_products ? $product->get_combo_products->pluck('product')->filter() : collect();
                                                        $comboIdsRaw = $product->combo_products;
                                                        if (is_string($comboIdsRaw)) {
                                                            $decodedCombo = json_decode($comboIdsRaw, true);
                                                            if (is_string($decodedCombo)) {
                                                                $decodedCombo = json_decode($decodedCombo, true);
                                                            }
                                                            $comboIdsRaw = is_array($decodedCombo) ? $decodedCombo : [];
                                                        }
                                                        $comboIds = array_values(array_filter((array) $comboIdsRaw, 'is_numeric'));

                                                        if ($comboFromRel->isNotEmpty()) {
                                                            $comboChildren = $comboFromRel;
                                                            $missingIds = array_diff($comboIds, $comboFromRel->pluck('id')->all());
                                                            if (!empty($missingIds)) {
                                                                $comboChildren = $comboChildren->concat(
                                                                    \App\Models\Product::with(['get_product_attributes', 'parent.get_product_attributes'])->whereIn('id', $missingIds)->get()
                                                                );
                                                            }
                                                        } elseif (!empty($comboIds)) {
                                                            $comboChildren = \App\Models\Product::with(['get_product_attributes', 'parent.get_product_attributes'])->whereIn('id', $comboIds)->get();
                                                        }
                                                        foreach ($comboChildren as $cc) {
                                                            $ccAttrSource = ($cc->get_product_attributes && $cc->get_product_attributes->isNotEmpty())
                                                                ? $cc
                                                                : (($cc->parent && $cc->parent->get_product_attributes && $cc->parent->get_product_attributes->isNotEmpty()) ? $cc->parent : null);
                                                            if (!empty($cc->has_variant) || $ccAttrSource) {
                                                                $hasComboVariant = true;
                                                                break;
                                                            }
                                                        }
                                                        $savedComboItems = $sale_item->combo_items ? $sale_item->combo_items->keyBy('product_id') : collect();
                                                    @endphp
                                                    <tr data-product-id="{{ $product->id }}"
                                                        data-has-variant="{{ $product->has_variant }}"
                                                        data-has-package="{{ $product->has_package ? 1 : 0 }}"
                                                        data-has-combo-variant="{{ $hasComboVariant ? 1 : 0 }}"
                                                        data-main-price="{{ $product->sale_price > 0 ? $product->sale_price : $product->regular_price }}"
                                                        data-wholesale-price="{{ $product->wholesale_price ?? '' }}"
                                                        data-min-wholesale-qty="{{ $product->min_wholesale_qty ?? 1 }}">
                                                        {{-- Crucial: Pass the index as the row_id --}}
                                                        <input type="hidden" name="row_ids[]" value="{{ $index }}">
                                                        <input type="hidden" name="sale_item_id[]" value="{{ $sale_item->id }}">
                                                        <input type="hidden" name="product_id[]" value="{{ $product->id }}">

                                                        <td class="text-left">
                                                            @if($comboChildren->isNotEmpty())
                                                                <div class="sale-combo-header">
                                                                    <img src="{{ $product->thumbnail ? asset($product->thumbnail) : ($product->image ? asset($product->image) : asset('backEnd/assets/images/no_image.png')) }}"
                                                                         alt="{{ $product->name }}" class="sale-combo-image">
                                                                    <div>
                                                                        <b>{{ Str::limit($product->name, 45) }}</b>
                                                                        <span class="badge bg-info-transparent ms-1">Combo Product</span>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <b>{{ Str::limit($product->name, 45) }}</b>
                                                            @endif
                                                            @if($product->wholesale_price && !empty($sale->is_wholesale))
                                                                <br><small class="text-success"><i class="ti ti-percentage"></i> Wholesale: {{ number_format($product->wholesale_price, 2) }}
                                                                    @if(($product->min_wholesale_qty ?? 1) > 1)(min {{ $product->min_wholesale_qty }})@endif
                                                                </small>
                                                            @endif
                                                            @if($product->has_package && $product->get_package && $product->get_package->isNotEmpty())
                                                                <div class="mt-1">
                                                                    <select name="package_choice[{{ $index }}]" class="form-select form-select-sm package-select" data-product-id="{{ $product->id }}" required>
                                                                        <option value="">-- Select Package --</option>
                                                                        @foreach($product->get_package as $pkg)
                                                                            @php
                                                                                $pkgPrice = ($pkg->pkg_sale_price > 0) ? (float) $pkg->pkg_sale_price : (float) ($pkg->pkg_regular_price ?? 0);
                                                                            @endphp
                                                                            <option value="{{ $pkg->id }}"
                                                                                    data-price="{{ number_format($pkgPrice, 2, '.', '') }}"
                                                                                    data-stock-out="{{ max(1, (int) ($pkg->pkg_stock_out ?? 1)) }}"
                                                                                    {{ $sale_item->package_id == $pkg->id ? 'selected' : '' }}>
                                                                                {{ $pkg->package_name }} — {{ number_format($pkgPrice, 2, '.', '') }} ({{ max(1, (int) ($pkg->pkg_stock_out ?? 1)) }} pcs)
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                            @endif
                                                            @if($product->has_variant)
                                                                @php
                                                                    $variant = $product->variantItems();
                                                                    $assignedIds = is_array($assignedIds ?? null) ? $assignedIds : [];
                                                                @endphp

                                                                @foreach($variant as $attr)
                                                                    <br><small><b>{{ $attr['attribute_name'] }}:</b></small>
                                                                    @foreach($attr['values'] as $val)
                                                                        <div class="form-check form-check-inline">
                                                                            <input type="radio"
                                                                                name="attribute_choice[{{ $index }}][{{ $attr['attribute_id'] }}]"
                                                                                class="attr_checkbox form-check-input"
                                                                                data-product-id="{{ $product->id }}"
                                                                                value="{{ $val['id'] }}"
                                                                                {{ in_array($val['id'], $assignedIds) ? 'checked' : '' }}
                                                                                required>
                                                                            <label class="form-check-label small">{{ $val['name'] }}</label>
                                                                        </div>
                                                                    @endforeach
                                                                @endforeach
                                                            @endif

                                                            @if($comboChildren->isNotEmpty())
                                                                <div class="sale-combo-list">
                                                                    @foreach($comboChildren as $child)
                                                                        @php
                                                                            $childAttrSource = ($child->get_product_attributes && $child->get_product_attributes->isNotEmpty())
                                                                                ? $child
                                                                                : (($child->parent && $child->parent->get_product_attributes && $child->parent->get_product_attributes->isNotEmpty()) ? $child->parent : $child);
                                                                            $childVariants = $childAttrSource->variantItems();
                                                                            $childHasVariant = $childVariants->isNotEmpty();
                                                                            $savedCombo = $savedComboItems->get($child->id);
                                                                            $savedComboAttrIds = $savedCombo && $savedCombo->attributes
                                                                                ? (json_decode($savedCombo->attributes, true) ?? [])
                                                                                : [];
                                                                            if (empty($savedComboAttrIds) && $savedCombo && ($savedCombo->combo_sku || $savedCombo->item_code)) {
                                                                                $matchedPa = $childAttrSource->get_product_attributes->first(function ($pa) use ($savedCombo) {
                                                                                    return ($savedCombo->item_code && $pa->variant_code === $savedCombo->item_code)
                                                                                        || ($savedCombo->combo_sku && $pa->variant_sku === $savedCombo->combo_sku);
                                                                                });
                                                                                if ($matchedPa && $matchedPa->attribute_item_ids) {
                                                                                    $savedComboAttrIds = is_array($matchedPa->attribute_item_ids)
                                                                                        ? $matchedPa->attribute_item_ids
                                                                                        : (json_decode($matchedPa->attribute_item_ids, true) ?? []);
                                                                                }
                                                                            }
                                                                            $savedComboAttrIds = is_array($savedComboAttrIds) ? array_map('strval', $savedComboAttrIds) : [];
                                                                        @endphp
                                                                        <div class="sale-combo-item">
                                                                            <div class="sale-combo-item-details">
                                                                                <div class="sale-combo-item-title">
                                                                                    <i class="ti ti-gift text-primary"></i>
                                                                                    <span>{{ Str::limit($child->name, 40) }}</span>
                                                                                    <span class="badge bg-primary-transparent ms-auto">Combo item</span>
                                                                                </div>
                                                                            @if($childHasVariant)
                                                                                @foreach($childVariants as $attr)
                                                                                    <div class="sale-combo-attribute">
                                                                                        <small class="text-muted">{{ $attr['attribute_name'] }}</small>
                                                                                        <div class="sale-combo-options">
                                                                                    @foreach($attr['values'] as $val)
                                                                                        @php $comboInputID = 'combo_attr_' . $index . '_' . $child->id . '_' . $val['id']; @endphp
                                                                                            <input type="radio"
                                                                                                name="combo_attribute_choice[{{ $index }}][{{ $child->id }}][{{ $attr['attribute_id'] }}]"
                                                                                                id="{{ $comboInputID }}"
                                                                                                class="btn-check combo_attr_checkbox"
                                                                                                data-product-id="{{ $product->id }}"
                                                                                                data-combo-product-id="{{ $child->id }}"
                                                                                                value="{{ $val['id'] }}"
                                                                                                {{ in_array((string) $val['id'], $savedComboAttrIds) ? 'checked' : '' }}
                                                                                                required>
                                                                                            <label for="{{ $comboInputID }}" class="btn btn-outline-primary btn-sm">{{ $val['name'] }}</label>
                                                                                    @endforeach
                                                                                        </div>
                                                                                    </div>
                                                                                @endforeach
                                                                            @endif
                                                                            </div>
                                                                            <div class="sale-combo-qty">
                                                                                <input type="number" class="form-control form-control-sm" value="{{ $sale_item->quantity ?? 1 }}" min="1" disabled aria-label="{{ $child->name }} quantity">
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        </td>

                                                        <td>
                                                            <input style="width: 70px; border: 1px solid #ddd;"
                                                                min="{{ ($product->min_wholesale_qty ?? 1) > 1 && !empty($sale->is_wholesale) ? $product->min_wholesale_qty : 1 }}"
                                                                data-min-ws-qty="{{ $product->min_wholesale_qty ?? 1 }}"
                                                                type="number"
                                                                class="form-control qty auto-select-number" name="qty[]" value="{{ $sale_item->quantity ?? 1 }}">
                                                        </td>
                                                        <td class="unit_price">
                                                            @if(!empty($sale->is_wholesale))
                                                                <input type="number" step="0.01" min="0" name="price[]"
                                                                    class="form-control price unit_price_input auto-select-number"
                                                                    value="{{ number_format($price, 2, '.', '') }}"
                                                                    style="width:100px; border: 1px solid #ddd;">
                                                            @else
                                                                <span class="unit_price_text">{{ number_format($price, 2, '.', '') }}</span>
                                                                <input type="hidden" name="price[]" class="price" value="{{ number_format($price, 2, '.', '') }}">
                                                            @endif
                                                        </td>
                                                        <td class="total_price">{{ number_format($price * ($sale_item->quantity ?? 1), 2, '.', '') }}</td>
                                                        <td>
                                                            <i class="ti ti-trash icon remove_btn text-danger" style="cursor:pointer"></i>
                                                        </td>
                                                    </tr>
                                                @endif
                                            @empty
                                                <tr class="no-product">
                                                    <td colspan="5" class="text-danger text-center">No Product Selected</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                {{-- Summary Fields --}}
                                <div class="row">
                                    <div class="col-md-6 col-7"></div> {{-- Shipping Methods can be added here if needed --}}

                                    <div class="col-md-6 col-5">
                                        @php
                                            $sub_total = $sale->sub_total ?? 0;
                                            $shipping_cost = $sale->shipping_cost ?? 0;
                                            $discount = $sale->discount ?? 0;
                                            $grand_total = $sale->total ?? 0;
                                            $paid = $sale->paid ?? 0;
                                            $due = $sale->due ?? 0;
                                        @endphp

                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end"><label class="col-form-label">Sub Total</label></div>
                                            <div class="col-md-5">
                                                <input type="number" name="sub_total" id="sub_total" class="form-control bg-light" value="{{ number_format($sub_total,2,'.','') }}" readonly>
                                            </div>
                                        </div>

                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end"><label class="col-form-label">Delivery Cost</label></div>
                                            <div class="col-md-5">
                                                <input type="number" name="shipping_cost" id="shipping_cost" class="form-control auto-select-number" value="{{ number_format($shipping_cost,2,'.','') }}">
                                            </div>
                                        </div>

                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end"><label class="col-form-label">Discount</label></div>
                                            <div class="col-md-5">
                                                <input type="number" name="discount" id="discount" class="form-control auto-select-number" value="{{ number_format($discount,2,'.','') }}">
                                            </div>
                                        </div>

                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end"><label class="col-form-label">Grand Total</label></div>
                                            <div class="col-md-5">
                                                <input type="number" name="total" id="grand_total" class="form-control bg-light" value="{{ number_format($grand_total,2,'.','') }}" readonly>
                                            </div>
                                        </div>

                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end"><label class="col-form-label">Paid</label></div>
                                            <div class="col-md-5">
                                                <input type="number" name="paid" id="paid" class="form-control" value="{{ number_format($paid,2,'.','') }}">
                                            </div>
                                        </div>

                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end"><label class="col-form-label">Due</label></div>
                                            <div class="col-md-5">
                                                <input type="number" name="due" id="due" class="form-control bg-light" value="{{ number_format($due,2,'.','') }}" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt">
                                <b>Notes</b>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col">
                                        <label class="form-label text-blue" for="customer_note">Customer Note</label>
                                        <textarea name="customer_note" id="customer_note" class="form-control">{{$sale->customer_note??null}}</textarea>
                                    </div>
                                    <div class="col">
                                        <label class="form-label text-purple" for="staff_note">Staff Note</label>
                                        <textarea name="staff_note" id="staff_note" class="form-control">{{$sale->staff_note??null}}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5 col-12">
                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt">
                                <b>Order & Customer Info</b>
                            </div>
                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col">
                                        <input type="hidden" name="store" value="{{$sale->store_id}}">
                                        <h6 class="mb-0"><span class="badge bg-dark">{{$sale->get_store->name}}</span> <br> <b>{{$sale->invoice_no}}</b></h6>
                                    </div>
                                    <div class="col">
                                        <label for="source" class="form-label">Source <span class="fw-bold text-danger">*</span></label>
                                        <select name="source" id="source" class="form-select" required>
                                            @foreach($sources as $source)
                                                @if($sale->source == 'direct')
                                                    <option value="{{ $source }}" {{ $sale->source == $source ? 'selected' : '' }} {{ $source != 'direct' ? 'disabled' : '' }}>
                                                        {{ ucfirst($source) }}
                                                    </option>
                                                @elseif($sale->source == 'incomplete')
                                                    <option value="{{ $source }}" {{ $sale->source == $source ? 'selected' : '' }} {{ $source != 'incomplete' ? 'disabled' : '' }}>
                                                        {{ ucfirst($source) }}
                                                    </option>
                                                @else
                                                    <option value="{{ $source }}" {{ $sale->source == $source ? 'selected' : '' }} {{ $source == 'direct' || $source == 'incomplete' ? 'disabled' : '' }}>
                                                        {{ ucfirst($source) }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    @if($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3)
                                        <div class="col">
                                            <label for="user_id" class="form-label">User <span class="fw-bold text-danger">*</span></label>
                                            <select name="user_id" id="user_id" class="form-select" required>
                                                <option value="">--Select Users--</option>
                                                @foreach($employees as $employee_id => $employee_name)
                                                    <option value="{{ $employee_id }}"
                                                            {{ $sale->assigned_to == $employee_id ? 'selected' : '' }}>
                                                        {{ $employee_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label required" for="price">Order Date <span class="fw-bold text-danger">*</span></label>
                                        <input type="text" class="form-control" name="order_date" id="order_date" autocomplete="off"
                                               value="{{date('d-m-Y',strtotime($sale->date))??null}}" required>
                                    </div>

                                    <div class="col">
                                        <label class="form-label" for="price">Invoice Number <span class="text-muted">(optional)</span></label>
                                        <input type="text" class="form-control" name="custom_invoice_no" value="{{$sale->custom_invoice_no??null}}">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    {{-- Wholesale Customer Dropdown (hidden by default) --}}
                                    <div id="wholesale_customer_block" class="mb-3" style="{{ $sale->is_wholesale ? '' : 'display:none;' }}">
                                        <label class="form-label text-warning fw-bold"><i class="ti ti-building-store me-1"></i>Select Wholesale Customer</label>
                                        <select id="wholesale_customer_select" class="form-select select2">
                                            <option value="">-- Select Wholesale Customer --</option>
                                            @foreach($wholesale_customers as $wc)
                                                <option value="{{ $wc->id }}"
                                                    data-name="{{ $wc->name }}"
                                                    data-email="{{ $wc->email }}"
                                                    data-phone="{{ $wc->phone }}"
                                                    data-address="{{ $wc->address }}"
                                                    data-trade="{{ $wc->trade_license }}">
                                                    {{ $wc->name }} &mdash; {{ $wc->phone }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label required" for="name">Customer Name <span class="fw-bold text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" id="name" autocomplete="off" value="{{$sale->customer_name ?? ''}}" required>
                                    </div>

                                    <div class="col">
                                        <label class="form-label required" for="phone">Customer Phone <span class="fw-bold text-danger">*</span></label>
                                        <input type="text" class="form-control" name="phone" id="phone" value="{{$sale->customer_phone ?? ''}}" required>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label required" for="address">Customer Address <span class="fw-bold text-danger">*</span></label>
                                        <textarea name="address" id="address" class="form-control" required>{{$sale->customer_address ?? ''}}</textarea>
                                    </div>
                                </div>

                                {{-- Wholesale-only fields --}}
                                <div id="wholesale_extra_fields" style="{{ $sale->is_wholesale ? '' : 'display:none;' }}">
                                    <div class="row mb-3">
                                        <div class="col">
                                            <label class="form-label" for="ws_email">Customer Email</label>
                                            <input type="email" class="form-control" name="email" id="ws_email" value="{{ $sale->customer->email ?? '' }}" placeholder="customer@email.com">
                                        </div>
                                        <div class="col">
                                            <label class="form-label" for="ws_trade_license">Trade License No.</label>
                                            <input type="text" class="form-control" name="trade_license" id="ws_trade_license" value="{{ $sale->customer->trade_license ?? '' }}" placeholder="Trade License #">
                                        </div>
                                    </div>
                                </div>
                                {{--<div class="row mb-3">
                                    <div class="col-md-6 col-12">
                                        <label class="form-label required" for="district">District</label>
                                        <select class="form-select" name="district" id="district" required>
                                            <option value="">--Select District--</option>
                                            @foreach($data['districts'] as $district)
                                                <option value="{{$district->name}}" {{$sale->district == $district->name ? "selected":""}}>{{$district->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>--}}
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt">
                                <b>Actions</b>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col mb-3">
                                        <label class="form-label" for="courier_id">Courier</label>
                                        <select name="courier_id" id="courier_id" class="form-select">
                                            <option value="">Select Courier</option>
                                            @foreach($couriers as $courier)
                                                <option value="{{$courier->id}}" {{$sale->courier_id==$courier->id?"selected":""}}>{{$courier->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="pathao_block">
                                        <div class="row">
                                            <div class="col mb-3">
                                                <label class="form-label" for="city_id">City</label>
                                                <select name="city_id" class="form-select city_id select2" {{$sale->courier_id != 1?"disabled":""}}></select>
                                            </div>

                                            <div class="col mb-3">
                                                <label class="form-label" for="city_id">Zone</label>
                                                <select name="zone_id" class="form-select zone_id select2" {{$sale->courier_id != 1?"disabled":""}}>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label" for="status">Order Status</label>
                                        <select name="status" id="status" class="form-select">
                                            <option value="0" {{$sale->status == 0?"selected":""}}>Pending</option>
                                            <option value="1" {{$sale->status == 1?"selected":""}}>Confirmed</option>
                                            <option value="2" {{$sale->status == 2?"selected":""}}>Hold</option>
                                            <option value="3" {{$sale->status == 3?"selected":""}}>Canceled</option>
                                            <option value="4" {{$sale->status == 4?"selected":""}}>Print</option>
                                            <option value="5" {{$sale->status == 5?"selected":""}}>Stockout</option>
                                            <option value="6" {{$sale->status == 6?"selected":""}}>Packaged</option>
                                            <option value="7" {{$sale->status == 7?"selected":""}}>Courier Entry</option>
                                            <option value="8" {{$sale->status == 8?"selected":""}}>On Delivery</option>
                                            <option value="9" {{$sale->status == 9?"selected":""}}>Delivered</option>
                                            <option value="10" {{$sale->status == 10?"selected":""}}>Partial Delivered</option>
                                            <option value="11" {{$sale->status == 11?"selected":""}}>Return</option>
                                            <option value="12" {{$sale->status == 12?"selected":""}}>Return Received</option>
                                            <option value="13" {{$sale->status == 13?"selected":""}}>Exchange</option>
                                        </select>
                                        @if($sale->status_reason)
                                            <br>
                                            <span class="text-warning">~{{$sale->status_reason}}</span>
                                        @endif
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label" for="payment_status">Payment Status</label>
                                        <select name="payment_status" id="payment_status" class="form-select">
                                            <option value="0" {{$sale->payment_status == 0 ? "selected":""}}>Unpaid</option>
                                            <option value="1" {{$sale->payment_status == 1 ? "selected":""}}>Paid</option>
                                        </select>
                                    </div>

                                    <div class="col-12 mb-3 cancel_reason_block" style="display: none">
                                        <div class="card mb-0">
                                            <div class="card-header p-2">Cancel Reason</div>
                                            <div class="card-body p-2">
                                                @foreach($cancel_reasons as $key => $reason)
                                                    <div class="form-check">
                                                        <input class="form-check-input cancel_reason" type="radio" name="cancel_reason" id="cancel_reason_{{$key}}"
                                                               value="{{$reason}}">
                                                        <label class="form-check-label" for="cancel_reason_{{$key}}">{{$reason}}</label>
                                                    </div>
                                                @endforeach
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="cancel_reason" id="cancel_reason_others" value="others_reason">
                                                    <label class="form-check-label" for="cancel_reason_others">Others</label>
                                                </div>
                                                <div class="mb-3 other_reason_area" style="display: none">
                                                    <textarea name="others" class="form-control" id="others" cols="30" rows="3"
                                                              placeholder="Type other cancel reason"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-12">
                                        <div class="card bg-success-transparent">
                                            <div class="card-body p-2">
                                                <p class="mb-2"><b>Courier Charge </b><small>(delivery charge + cod charge - discount)</small></p>
                                                <div class="row">
                                                    <div class="col">
                                                        <label for="c_delivery_charge" class="form-label">Delivery Charge</label>
                                                        <input type="text" name="c_delivery_charge" id="c_delivery_charge" class="form-control form-control-sm"
                                                               value="{{number_format($sale->c_delivery_charge,2,'.','')??0}}">
                                                    </div>

                                                    <div class="col">
                                                        <label for="c_cod_charge" class="form-label">COD Charge</label>
                                                        <input type="text" name="c_cod_charge" id="c_cod_charge" class="form-control form-control-sm"
                                                               value="{{number_format($sale->c_cod_charge,2,'.','')??0}}">
                                                    </div>

                                                    <div class="col">
                                                        <label for="c_discount" class="form-label">Discount</label>
                                                        <input type="text" name="c_discount" id="c_discount" class="form-control form-control-sm"
                                                               value="{{number_format($sale->c_discount,2,'.','')??0}}">
                                                    </div>

                                                    <div class="col">
                                                        <label for="c_delivery_fee" class="form-label">Total Fee</label>
                                                        <input type="text" name="c_delivery_fee" id="c_delivery_fee" class="form-control form-control-sm"
                                                               value="{{number_format($sale->c_delivery_fee,2,'.','')??0}}">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <button type="submit" id="submit-btn" class="btn btn-success w-100">Update</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>
    <script>
        $('.select2').select2();

        // ── Wholesale state (initialized from saved sale) ─────────────────
        let isWholesale = {{ $sale->is_wholesale ? 'true' : 'false' }};

        function calcSubTotal() {
            let result = 0;
            $('.total_price').each(function () {
                result += parseFloat($(this).text()) || 0;
            });
            $('#sub_total').val(result.toFixed(2));
        }

        function finalCalc() {
            calcSubTotal();
            let shipping = parseFloat($('#shipping_cost').val()) || 0;
            let discount = parseFloat($('#discount').val()) || 0;
            let sub = parseFloat($('#sub_total').val()) || 0;
            let paid = parseFloat($('#paid').val()) || 0;
            let total = (sub + shipping) - discount;
            $('#grand_total').val(total.toFixed(2));
            $('#due').val((total - paid).toFixed(2));
        }

        function checkProductRows() {
            let rowCount = $('#product-put .total_price').length;
            if (rowCount > 0) {
                $('#submit-btn').prop('disabled', false).removeClass('btn-secondary').addClass('btn-success');
            } else {
                $('#submit-btn').prop('disabled', true).removeClass('btn-success').addClass('btn-secondary');
            }
        }

        function reloadProductRows() {
            let rows = [];
            $('#product-put tr[data-product-id]').each(function () {
                rows.push({ id: $(this).data('product-id'), qty: $(this).find('.qty').val() || 1 });
            });
            $('#product-put').empty();
            $('.no-product').show();

            if (rows.length === 0) { finalCalc(); checkProductRows(); return; }

            let loaded = 0;
            rows.forEach(function (r) {
                $.ajax({
                    url: '{{ route('sale.ajax.get.products') }}',
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", id: r.id, is_wholesale: isWholesale ? 1 : 0 },
                    success: function (html) {
                        $('.no-product').hide();
                        let $newRow = $(html);
                        $newRow.find('.qty').val(r.qty);
                        $newRow.find('.sale-combo-qty input').val(r.qty);
                        let price = parseFloat($newRow.find('.price').val()) || 0;
                        $newRow.find('.total_price').text((price * r.qty).toFixed(2));
                        $('#product-put').append($newRow);
                        loaded++;
                        if (loaded === rows.length) { finalCalc(); checkProductRows(); }
                    }
                });
            });
        }

        $(document).ready(function () {
            checkProductRows();

            // ── Wholesale Toggle ──────────────────────────────────────────
            $('#wholesale_toggle').on('change', function () {
                isWholesale = $(this).is(':checked');
                $('#is_wholesale_input').val(isWholesale ? 1 : 0);

                if (isWholesale) {
                    $('#wholesale_customer_block').slideDown(200);
                    $('#wholesale_extra_fields').slideDown(200);
                    setTimeout(function() { $('#wholesale_customer_select').select2(); }, 250);
                } else {
                    $('#wholesale_customer_block').slideUp(200);
                    $('#wholesale_extra_fields').slideUp(200);
                    $('#wholesale_customer_select').val('').trigger('change');
                    $('#ws_email').val('');
                    $('#ws_trade_license').val('');
                }
                reloadProductRows();
            });

            // ── Wholesale Customer Selection ──────────────────────────────
            $(document).on('change', '#wholesale_customer_select', function () {
                let opt = $(this).find('option:selected');
                if (!opt.val()) return;
                $('#name').val(opt.data('name'));
                $('#phone').val(opt.data('phone'));
                $('#address').val(opt.data('address'));
                $('#ws_email').val(opt.data('email'));
                $('#ws_trade_license').val(opt.data('trade'));
            });

            // ── Remove Product Row ────────────────────────────────────────
            $(document).on('click', '.remove_btn', function () {
                $(this).closest('tr').remove();
                finalCalc();
                let hasProducts = $('.total_price').length > 0;
                $('.no-product').toggle(!hasProducts);
                checkProductRows();
            });

            // ── Unit Price Change (Wholesale editable) ───────────────────
            $(document).on('input keyup change', '.unit_price_input', function () {
                let row = $(this).closest('tr');
                let price = parseFloat($(this).val()) || 0;
                let qty = parseInt(row.find('.qty').val()) || 0;
                row.find('.total_price').text((price * qty).toFixed(2));
                finalCalc();
            });

            // ── Qty Change: validate min wholesale qty ───────────────────
            $(document).on('input keyup change', '.qty', function () {
                let row = $(this).closest('tr');
                let price = parseFloat(row.find('.price').val()) || parseFloat(row.find('.unit_price_text').text()) || parseFloat(row.find('.unit_price').text()) || 0;
                let qty = parseInt($(this).val()) || 0;

                if (isWholesale) {
                    let minWsQty = parseInt(row.data('min-wholesale-qty')) || 1;
                    if (minWsQty > 1 && qty < minWsQty) {
                        toastr.options = { positionClass: 'toast-top-center', timeOut: 2500 };
                        toastr.warning('Min. wholesale qty for this product is ' + minWsQty);
                        $(this).val(minWsQty);
                        qty = minWsQty;
                    }
                }

                row.find('.total_price').text((price * qty).toFixed(2));
                finalCalc();
            });

            // ── Package Selection ─────────────────────────────────────────
            $(document).on('change', '.package-select', function () {
                const $select = $(this);
                const $row = $select.closest('tr');
                const productId = $select.data('product-id');
                const pkgId = $select.val();
                const qty = parseInt($row.find('.qty').val()) || 1;

                if (pkgId) {
                    let duplicate = false;
                    $('#product-put tr').not($row).each(function () {
                        const otherId = $(this).data('product-id');
                        const otherPkg = $(this).find('.package-select').val();
                        if (productId == otherId && pkgId == otherPkg) duplicate = true;
                    });
                    if (duplicate) {
                        toastr.options = { positionClass: 'toast-top-center', timeOut: 2000 };
                        toastr.error('This package already exists!');
                        $select.val('');
                        return;
                    }
                }

                const pkgPrice = parseFloat($select.find('option:selected').data('price')) || parseFloat($row.data('main-price')) || 0;
                $row.find('.price').val(pkgPrice.toFixed(2));
                $row.find('.unit_price_text').text(pkgPrice.toFixed(2));
                $row.find('.total_price').text((pkgPrice * qty).toFixed(2));
                finalCalc();
            });

            // ── Variant Selection ─────────────────────────────────────────
            $(document).on('change', '.attr_checkbox', function() {
                const $row = $(this).closest('tr');
                const productId = $(this).data('product-id');
                const qty = parseInt($row.find('.qty').val()) || 1;
                const selected = $row.find('.attr_checkbox:checked').map((i, el) => el.value).get().sort().join(',');

                let duplicate = false;
                $('#product-put tr').not($row).each(function() {
                    const otherId = $(this).data('product-id');
                    const otherAttr = $(this).find('.attr_checkbox:checked').map((i, el) => el.value).get().sort().join(',');
                    if (productId == otherId && selected === otherAttr) duplicate = true;
                });

                if (duplicate) {
                    toastr.options = { positionClass: 'toast-top-center', timeOut: 2000 };
                    toastr.error('This variant already exists!');
                    $(this).prop('checked', false);
                    $row.css('background-color', '#ff00000d');
                    finalCalc();
                    return;
                } else {
                    $row.css('background-color', '');
                }

                $.get("{{ route('sale.ajax.get.variant-details') }}", {
                    product_id: productId,
                    attribute_ids: selected.split(','),
                    is_wholesale: isWholesale ? 1 : 0
                }).done(function(price) {
                    if (price) {
                        const p = parseFloat(price) || 0;
                        $row.find('.price').val(p.toFixed(2));
                        $row.find('.unit_price_text').text(p.toFixed(2));
                        $row.find('.total_price').text((p * qty).toFixed(2));
                        finalCalc();
                    } else {
                        const mainPrice = isWholesale && $row.data('wholesale-price')
                            ? parseFloat($row.data('wholesale-price'))
                            : parseFloat($row.data('main-price')) || 0;
                        $row.find('.price').val(mainPrice.toFixed(2));
                        $row.find('.unit_price_text').text(mainPrice.toFixed(2));
                        $row.find('.total_price').text((mainPrice * qty).toFixed(2));
                        finalCalc();
                    }
                }).fail(function() {
                    const mainPrice = isWholesale && $row.data('wholesale-price')
                        ? parseFloat($row.data('wholesale-price'))
                        : parseFloat($row.data('main-price')) || 0;
                    $row.find('.price').val(mainPrice.toFixed(2));
                    $row.find('.unit_price_text').text(mainPrice.toFixed(2));
                    $row.find('.total_price').text((mainPrice * qty).toFixed(2));
                    finalCalc();
                });
            });

            $(document).on('input keyup change', '#shipping_cost, #discount, #paid', finalCalc);
            $(document).on('input change', '.qty', function () {
                $(this).closest('tr').find('.sale-combo-qty input').val(this.value);
            });

            $(document).on('click', '.shipping_method', function () {
                $('#shipping_cost').val($(this).data('amount'));
                finalCalc();
            });

            // ── Add Product Row ───────────────────────────────────────────
            $(document).on('change', '#product-select', function () {
                let productId = $(this).val();
                if (!productId) return;

                let exists = false;
                $('#product-put tr').each(function () {
                    let pid = $(this).data('product-id');
                    let hasVariant = $(this).data('has-variant');
                    let hasPackage = $(this).data('has-package');
                    let hasComboVariant = $(this).data('has-combo-variant');
                    if (pid == productId && hasVariant == 0 && hasPackage == 0 && hasComboVariant == 0) { exists = true; return false; }
                });
                if (exists) {
                    toastr.options = { positionClass: 'toast-top-center', timeOut: 2000 };
                    toastr.error('This product already exists!');
                    $(this).val('').trigger('change');
                    return;
                }
                $.ajax({
                    url: '{{ route('sale.ajax.get.products') }}',
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", id: productId, is_wholesale: isWholesale ? 1 : 0 },
                    success: function (data) {
                        $('.no-product').hide();
                        $('#product-put').append(data);
                        $('#product-select').val('').trigger('change');
                        finalCalc();
                        checkProductRows();
                    }
                });
            });
        });
    </script>


    <script>
        function pathao_input_off() {
            $('.pathao_block').find('.city_id').prop('disabled', true);
            $('.pathao_block').find('.zone_id').prop('disabled', true);
        }

        function pathao_input_on() {
            $('.pathao_block').find('.city_id').prop('disabled', false);
            $('.pathao_block').find('.zone_id').prop('disabled', false);
        }

        //calculate courier charge
        function calculate_courier_charge() {
            var c_delivery_charge = parseFloat($('#c_delivery_charge').val());
            var c_cod_charge = parseFloat($('#c_cod_charge').val());
            var c_discount = parseFloat($('#c_discount').val());
            var total_delivery_fee = (c_delivery_charge + c_cod_charge) - c_discount;
            $('#c_delivery_fee').val(total_delivery_fee.toFixed(2));
        }

        $(document).ready(function () {
            //get courier cities
            $(document).on('change', '#courier_id', function () {
                if ($(this).val() == 1) {
                    $('.pathao_block').css('display', 'block');
                    pathao_input_on();
                } else if ($(this).val() == 5) {
                    $('.pathao_block').css('display', 'block');
                    pathao_input_on();
                } else {
                    $('.pathao_block').css('display', 'none');
                    pathao_input_off();
                }

                $(".city_id").empty();
                $(".city_id").append('<option value="">Loading...</option>');
                $(".zone_id").empty();
                $(".zone_id").append('<option value="">Select A Zone</option>');

                var that = $(this);
                var CSRF_TOKEN = `{{ csrf_token() }}`;
                $.ajax({
                    url: '{{ route('get.courier.cities') }}',
                    type: 'POST',
                    data: {
                        _token: CSRF_TOKEN,
                        courier_id: $(this).val(),
                        address: $('#address').val()
                    },
                    success: function (data) {
                        $(".city_id").empty();
                        $(".city_id").append('<option value="">Select A City</option>');
                        $.each(data, function (index, value) {
                            $(".pathao_block .city_id").append(new Option(value, index));
                        });
                    }
                });
            });

            //get courier cities
            $(document).on('change', '.city_id', function () {
                $(".zone_id").empty();
                $(".zone_id").append('<option value="">Loading...</option>');

                var that = $(this);
                var CSRF_TOKEN = `{{ csrf_token() }}`;
                $.ajax({
                    url: '{{ route('get.courier.zone') }}',
                    type: 'POST',
                    data: {
                        _token: CSRF_TOKEN,
                        courier_id: $('#courier_id').val(),
                        city_id: $(this).val()
                    },
                    success: function (data) {
                        $(".zone_id").empty();
                        $(".zone_id").append('<option value="">Select A Zone</option>');
                        $.each(data, function (index, value) {
                            $(".pathao_block .zone_id").append(new Option(value, index));
                        });
                    }
                });
            });

            //if select cancel status then reason need to be added
            $(document).on('change', '#status', function () {
                if ($(this).val() == 3) {
                    $('.cancel_reason_block').show();
                    $('.cancel_reason').prop('required', true);
                } else {
                    $('.cancel_reason_block').hide();
                    $('.cancel_reason').prop('required', false);
                }
            });

            $('input[name="cancel_reason"]').change(function () {
                if ($(this).val() === 'others_reason') {
                    $('.other_reason_area').show();
                    $('#others').prop('required', true);
                    $('.cancel_reason').prop('required', false);
                } else {
                    $('.other_reason_area').hide();
                    $('#others').prop('required', false);
                    $('.cancel_reason').prop('required', true);
                }
            });

            $(document).on('keyup', '#c_delivery_charge, #c_discount, #c_cod_charge', function () {
                calculate_courier_charge();
            });

            $(document).on('keyup', '#total_delivery_fee', function () {
                $('#c_delivery_charge').val(0);
                $('#cod_charge').val(0);
            });
        });

        $(document).ready(function () {
            if ($('#courier_id').val()) {
                if ($('#courier_id').val() == 1) {
                    $('.pathao_block').css('display', 'block');
                    pathao_input_on();
                    var CSRF_TOKEN = `{{ csrf_token() }}`;
                    $.ajax({
                        url: '{{ route('get.courier.cities.zones.block') }}',
                        type: 'POST',
                        data: {
                            _token: CSRF_TOKEN,
                            courier_id: '{{$sale->courier_id}}',
                            city_id: '{{$sale->city_id}}',
                            zone_id: '{{$sale->zone_id}}',
                        },
                        success: function (data) {
                            if (data) {
                                $('.pathao_block').html(data);
                            }
                        }
                    });
                } else if ($('#courier_id').val() == 5) {
                    $('.pathao_block').css('display', 'block');
                    pathao_input_on();
                    var CSRF_TOKEN = `{{ csrf_token() }}`;
                    $.ajax({
                        url: '{{ route('get.courier.cities.zones.block') }}',
                        type: 'POST',
                        data: {
                            _token: CSRF_TOKEN,
                            courier_id: '{{$sale->courier_id}}',
                            city_id: '{{$sale->city_id}}',
                            zone_id: '{{$sale->zone_id}}',
                        },
                        success: function (data) {
                            if (data) {
                                $('.pathao_block').html(data);
                            }
                        }
                    });
                }
            }
        });

    </script>
@endsection


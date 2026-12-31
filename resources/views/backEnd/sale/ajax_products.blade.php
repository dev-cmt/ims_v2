@php
    $uniqRow = uniqid();
    $regularPrice = $data->sale_price > 0 ? $data->sale_price : $data->regular_price;
    $wholesalePrice = $data->wholesale_price > 0 ? $data->wholesale_price : null;
    $minWholesaleQty = $data->min_wholesale_qty ?? 1;

    // Use wholesale price if wholesale mode is on and wholesale price is set
    if (!empty($is_wholesale)) {
        if ($data->has_variant && isset($attributes) && $attributes->variant_wholesale_price > 0) {
            $price = $attributes->variant_wholesale_price;
        } elseif ($wholesalePrice) {
            $price = $wholesalePrice;
        } elseif ($data->has_variant && isset($attributes)) {
            $price = $attributes->variant_price;
        } else {
            $price = $regularPrice;
        }
    } elseif ($data->has_variant && isset($attributes)) {
        $price = $attributes->variant_price;
    } elseif ($data->has_package && $data->get_package && $data->get_package->isNotEmpty()) {
        $firstPkg = $data->get_package->first();
        $price = ($firstPkg->pkg_sale_price > 0) ? $firstPkg->pkg_sale_price : ($firstPkg->pkg_regular_price ?? 0);
    } else {
        $price = $regularPrice;
    }

    // Resolve combo child products (if combo)
    $comboChildren = collect();
    $hasComboVariant = false;
    $comboFromRel = $data->get_combo_products ? $data->get_combo_products->pluck('product')->filter() : collect();
    $comboIdsRaw = $data->combo_products;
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
@endphp

<tr data-product-id="{{ $data->id }}"
    data-has-variant="{{ $data->has_variant }}"
    data-has-package="{{ $data->has_package ? 1 : 0 }}"
    data-has-combo-variant="{{ $hasComboVariant ? 1 : 0 }}"
    data-main-price="{{ $regularPrice }}"
    data-wholesale-price="{{ $wholesalePrice ?? '' }}"
    data-min-wholesale-qty="{{ $minWholesaleQty }}">

    {{-- Unique row ID to map radio buttons --}}
    <input type="hidden" name="row_ids[]" value="{{ $uniqRow }}">
    <input type="hidden" name="sale_item_id[]" value="">
    <input type="hidden" name="product_id[]" value="{{ $data->id }}">

    <td class="text-left">
        @if($comboChildren->isNotEmpty())
            <div class="sale-combo-header">
                <img src="{{ $data->thumbnail ? asset($data->thumbnail) : ($data->image ? asset($data->image) : asset('backEnd/assets/images/no_image.png')) }}"
                     alt="{{ $data->name }}" class="sale-combo-image">
                <div>
                    <b>{{ Str::limit($data->name, 45) }}</b>
                    <span class="badge bg-info-transparent ms-1">Combo Product</span>
                </div>
            </div>
        @else
            <b>{{ Str::limit($data->name, 45) }}</b>
        @endif
        @if($wholesalePrice && !empty($is_wholesale))
            <br><small class="text-success"><i class="ti ti-percentage"></i> Wholesale: {{ number_format($wholesalePrice, 2) }}
                @if($minWholesaleQty > 1)(min {{ $minWholesaleQty }})@endif
            </small>
        @endif

        @if($data->has_package && $data->get_package && $data->get_package->isNotEmpty())
            <div class="mt-1">
                <select name="package_choice[{{ $uniqRow }}]" class="form-select form-select-sm package-select" data-product-id="{{ $data->id }}" required>
                    @foreach($data->get_package as $pkg)
                        @php
                            $pkgPrice = ($pkg->pkg_sale_price > 0) ? (float) $pkg->pkg_sale_price : (float) ($pkg->pkg_regular_price ?? 0);
                        @endphp
                        <option value="{{ $pkg->id }}"
                                data-price="{{ number_format($pkgPrice, 2, '.', '') }}"
                                data-stock-out="{{ max(1, (int) ($pkg->pkg_stock_out ?? 1)) }}">
                            {{ $pkg->package_name }} — {{ number_format($pkgPrice, 2, '.', '') }} ({{ max(1, (int) ($pkg->pkg_stock_out ?? 1)) }} pcs)
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if($data->has_variant)
            @php $variant = $data->variantItems(); @endphp

            @foreach($variant as $attr)
                <br><small><b>{{ $attr['attribute_name'] }}:</b></small>
                @foreach($attr['values'] as $vKey => $val)
                    @php $inputID = 'attr_' . $uniqRow . '_' . $val['id']; @endphp
                    <div class="form-check form-check-inline">
                        <input type="radio"
                            name="attribute_choice[{{ $uniqRow }}][{{ $attr['attribute_id'] }}]"
                            id="{{ $inputID }}"
                            class="attr_checkbox form-check-input"
                            data-product-id="{{ $data->id }}"
                            value="{{ $val['id'] }}"
                            required>
                        <label for="{{ $inputID }}" class="form-check-label small">
                            {{ $val['name'] }}
                        </label>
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
                                    @php $comboInputID = 'combo_attr_' . $uniqRow . '_' . $child->id . '_' . $val['id']; @endphp
                                        <input type="radio"
                                            name="combo_attribute_choice[{{ $uniqRow }}][{{ $child->id }}][{{ $attr['attribute_id'] }}]"
                                            id="{{ $comboInputID }}"
                                            class="btn-check combo_attr_checkbox"
                                            data-product-id="{{ $data->id }}"
                                            data-combo-product-id="{{ $child->id }}"
                                            value="{{ $val['id'] }}"
                                            required>
                                        <label for="{{ $comboInputID }}" class="btn btn-outline-primary btn-sm">
                                            {{ $val['name'] }}</label>
                                @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @endif
                        </div>
                        <div class="sale-combo-qty">
                            <input type="number" class="form-control form-control-sm" value="{{ $minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1 }}" min="1" disabled aria-label="{{ $child->name }} quantity">
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </td>

    <td>
        <input type="number" name="qty[]" class="form-control qty auto-select-number"
               value="{{ $minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1 }}"
               min="{{ $minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1 }}"
               data-min-ws-qty="{{ $minWholesaleQty }}"
               style="width:70px; border: 1px solid #ddd;">
    </td>

    <td class="unit_price">
        @if(!empty($is_wholesale))
            <input type="number" step="0.01" min="0" name="price[]"
                   class="form-control price unit_price_input auto-select-number"
                   value="{{ number_format($price, 2, '.', '') }}"
                   style="width:100px; border: 1px solid #ddd;">
        @else
            <span class="unit_price_text">{{ number_format($price, 2, '.', '') }}</span>
            <input type="hidden" name="price[]" class="price" value="{{ number_format($price, 2, '.', '') }}">
        @endif
    </td>
    <td class="total_price">{{ number_format($price * ($minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1), 2, '.', '') }}</td>

    <td>
        <i class="ti ti-trash icon remove_btn text-danger" style="cursor:pointer"></i>
    </td>
</tr>

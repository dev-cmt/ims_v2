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
@endphp

<tr data-product-id="{{ $data->id }}"
    data-has-variant="{{ $data->has_variant }}"
    data-has-package="{{ $data->has_package ? 1 : 0 }}"
    data-main-price="{{ $regularPrice }}"
    data-wholesale-price="{{ $wholesalePrice ?? '' }}"
    data-min-wholesale-qty="{{ $minWholesaleQty }}">

    {{-- Unique row ID to map radio buttons --}}
    <input type="hidden" name="row_ids[]" value="{{ $uniqRow }}">
    <input type="hidden" name="product_id[]" value="{{ $data->id }}">

    <td class="text-left">
        <b>{{ Str::limit($data->name, 45) }}</b>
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
    </td>

    <td>
        <input type="number" name="qty[]" class="form-control qty auto-select-number"
               value="{{ $minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1 }}"
               min="{{ $minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1 }}"
               data-min-ws-qty="{{ $minWholesaleQty }}"
               style="width:70px; border: 1px solid #ddd;">
        <input type="hidden" name="price[]" class="price" value="{{ number_format($price, 2, '.', '') }}">
    </td>

    <td class="unit_price">{{ number_format($price, 2, '.', '') }}</td>
    <td class="total_price">{{ number_format($price * ($minWholesaleQty > 1 && !empty($is_wholesale) ? $minWholesaleQty : 1), 2, '.', '') }}</td>

    <td>
        <i class="ti ti-trash icon remove_btn text-danger" style="cursor:pointer"></i>
    </td>
</tr>

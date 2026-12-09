@php
    $rowId = $item['row_id'];
    $product = $item['product'];
    $price = number_format($item['price'], 2, '.', '');
    $qty = $item['qty'];
    $assignedIds = $item['assignedIds'] ?? [];
@endphp

<tr class="product-row" data-row-id="{{ $rowId }}" data-product-id="{{ $product->id }}">
    <input type="hidden" name="row_ids[]" value="{{ $rowId }}">
    <input type="hidden" name="product_id[]" value="{{ $product->id }}">

    <td>
        <strong>{{ \Illuminate\Support\Str::limit($product->name, 45) }}</strong>
        <br><small class="text-muted">SKU: <span class="row-sku">{{ $item['sku'] }}</span></small>

        @if($product->has_package && $product->get_package && $product->get_package->isNotEmpty())
            <div class="mt-1">
                <select name="package_choice[{{ $rowId }}]" class="form-select form-select-sm incomplete-package-select" data-product-id="{{ $product->id }}" required>
                    <option value="">-- Select Package --</option>
                    @foreach($product->get_package as $pkg)
                        @php
                            $pkgPrice = ($pkg->pkg_sale_price > 0) ? (float) $pkg->pkg_sale_price : (float) ($pkg->pkg_regular_price ?? 0);
                        @endphp
                        <option value="{{ $pkg->id }}"
                                data-price="{{ number_format($pkgPrice, 2, '.', '') }}"
                                {{ (string) ($item['package_id'] ?? '') === (string) $pkg->id ? 'selected' : '' }}>
                            {{ $pkg->package_name }} — {{ number_format($pkgPrice, 2, '.', '') }} ({{ max(1, (int) ($pkg->pkg_stock_out ?? 1)) }} pcs)
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        @if($product->has_variant)
            @php $variant = $product->variantItems(); @endphp
            @foreach($variant as $attr)
                <div class="mt-1">
                    <small class="fw-bold text-primary">{{ $attr['attribute_name'] }}:</small><br>
                    @foreach($attr['values'] as $val)
                        @php $inputID = 'attr_' . $rowId . '_' . $val['id']; @endphp
                        <div class="form-check form-check-inline">
                            <input type="radio"
                                name="attribute_choice[{{ $rowId }}][{{ $attr['attribute_id'] }}]"
                                id="{{ $inputID }}"
                                class="variant-choice form-check-input"
                                data-row-id="{{ $rowId }}"
                                data-product-id="{{ $product->id }}"
                                value="{{ $val['id'] }}"
                                {{ in_array((string)$val['id'], $assignedIds) ? 'checked' : '' }}
                                required>
                            <label for="{{ $inputID }}" class="form-check-label small">
                                {{ $val['name'] }}
                            </label>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @endif
    </td>

    <td style="width: 100px;">
        <input type="number" name="qty[]" class="form-control form-control-sm qty-input" value="{{ $qty }}" min="1">
    </td>

    <td style="width: 120px;">
        <input type="number" step="0.01" name="price[]" class="form-control form-control-sm price-input" value="{{ $price }}">
    </td>

    <td class="align-middle fw-bold row-total text-end">
        {{ number_format($price * $qty, 2, '.', '') }}
    </td>

    <td class="text-center align-middle" style="width: 40px;">
        <button type="button" class="btn btn-sm btn-outline-danger remove-product-btn p-1 px-2" title="Remove">
            <i class="ri-delete-bin-line"></i>
        </button>
    </td>
</tr>

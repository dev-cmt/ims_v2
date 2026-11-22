<tr class="adjustment-item"
    data-product-id="{{ $product->id }}"
    data-has-variant="{{ $product->has_variant ? 1 : 0 }}">

    {{-- SL --}}
    <td class="row-index text-center">1</td>

    {{-- Product --}}
    <td>
        <strong>{{ $product->name }}</strong><br>
        <small class="text-muted">SKU: {{ $product->sku }}</small>

        <input type="hidden"
               name="adjustments[{{ $product->id }}][product_id]"
               value="{{ $product->id }}">
    </td>

    {{-- Variant --}}
    <td>
        @if($product->has_variant && $product->get_product_attributes->count() > 0)

            <select name="adjustments[{{ $product->id }}][variant_id]"
                    class="form-select form-select-sm variant-select"
                    required>

                <option value="">-- Select Variant --</option>

                @foreach($product->get_product_attributes as $variant)
                    <option value="{{ $variant->id }}" data-stock="{{ $variant->available_stock }}">
                        {{ $variant->variant_sku }} - {{ $variant->getAttributeNames() }}
                        (Stock: {{ $variant->available_stock }})
                    </option>
                @endforeach
            </select>

        @else
            <span class="badge bg-light text-dark">Regular Product</span>
            <input type="hidden"
                   name="adjustments[{{ $product->id }}][variant_id]"
                   value="">
        @endif
    </td>

    {{-- Type --}}
    <td>
        <select name="adjustments[{{ $product->id }}][type]"
                class="form-select form-select-sm adjustment-type">
            <option value="IN">In (+)</option>
            <option value="OUT" selected>Out (-)</option>
        </select>
    </td>

    {{-- Quantity --}}
    <td>
        <input type="number"
               name="adjustments[{{ $product->id }}][quantity]"
               class="form-control form-control-sm adjustment-quantity"
               min="1"
               value="1"
               required>
    </td>

    {{-- Reason --}}
    <td>
        <input type="text"
               name="adjustments[{{ $product->id }}][reason]"
               class="form-control form-control-sm"
               placeholder="Reason (Optional)"
               value="Stock Adjustment">
    </td>

    {{-- Action --}}
    <td class="text-center">
        <button type="button" class="btn btn-sm btn-danger remove-row">
            <i class="ri-delete-bin-line"></i>
        </button>
    </td>
</tr>

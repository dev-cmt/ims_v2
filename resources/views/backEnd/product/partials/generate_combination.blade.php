@if(count($combinations) > 0)
    <table class="table table-bordered card-table datatable mt-2">
        <thead>
            <tr>
                <th class="text-center">Attributes</th>
                <th class="text-center">Price</th>
                <th class="text-center">Wholesale Price</th>
                <th class="text-center">SKU</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($combinations as $idx => $combination)
                @php
                    // Sort for stable matching
                    $sorted = $combination;
                    sort($sorted);
                    $jsonIds = json_encode(array_values($sorted));

                    // Generate a stable SKU from the sorted attribute item IDs.
                    $nameParts = collect($sorted)->map(function($id) use ($valueNames) {
                        return str_replace(' ', '_', $valueNames[$id] ?? 'unknown');
                    });

                    $displayName = $nameParts->implode('-');
                    $skuPart = strtolower($displayName);

                    // Default values
                    $unit_price = $base_price;
                    $wholesale_price = $base_wholesale_price ?? null;
                    $finalSku = $m_sku ? $m_sku . '-' . $skuPart : $skuPart;

                    // Check existing
                    $existingVariant = \App\Models\ProductAttribute::where('product_id', $product_id)->where('attribute_item_ids', $jsonIds)->first();

                    // Override if exists
                    if ($existingVariant) {
                        $unit_price = $existingVariant->variant_price;
                        $wholesale_price = $existingVariant->variant_wholesale_price;
                        $finalSku = $existingVariant->variant_sku;
                    }
                @endphp

                <tr class="variant">
                    <td class="text-center">
                        <label class="control-label">{{ str_replace('_', ' ', $displayName) }}</label>
                        <input type="hidden" name="variant_id[]" value="{{ optional($existingVariant)->id }}">
                        <input type="hidden" name="attribute_item_ids[]" value="{{ $jsonIds }}">
                        <input type="hidden" name="variant_name[]" value="{{ $displayName }}">
                    </td>
                    <td>
                        <input type="number" name="variant_price[]" value="{{ (int) $unit_price }}" step="0.01" class="form-control" required>
                    </td>
                    <td>
                        <input type="number" name="variant_wholesale_price[]" value="{{ $wholesale_price ? number_format($wholesale_price, 2, '.', '') : '' }}" step="0.01" class="form-control" placeholder="0.00">
                    </td>
                    <td>
                        <input type="text" name="variant_sku[]" value="{{ $finalSku }}"
                            class="form-control sku-field" readonly required>
                    </td>
                    <input type="hidden" name="variant_code[]"
                        value="{{ optional($existingVariant)->variant_code }}">
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

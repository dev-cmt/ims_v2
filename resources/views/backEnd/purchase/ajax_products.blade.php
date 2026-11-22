@if(count($product->get_product_attributes) > 0)
    <tr class="item-row-template product_row align-middle">
        <td colspan="3" class="p-2">
            <div class="card border mb-0 shadow-none rounded-2 bg-light">
                <div class="card-header bg-white py-2 px-3 d-flex align-items-center justify-content-between border-bottom">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-primary-transparent text-primary border border-primary-subtle font-monospace fs-11">
                            #{{ $product->sku ?: $product->product_code }}
                        </span>
                        <strong class="text-dark fs-13">{{ $product->name }}</strong>
                        <span class="badge bg-secondary-transparent text-secondary fs-11">{{ count($product->get_product_attributes) }} Variants</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 bg-white align-middle">
                            <thead class="bg-light">
                                <tr class="text-muted fs-11 text-uppercase">
                                    <th class="text-center" style="width: 40px;"><i class="ri-delete-bin-line"></i></th>
                                    <th>Variant Details</th>
                                    <th class="text-center" style="width: 130px;">Quantity</th>
                                    <th class="text-center" style="width: 150px;">Purchase Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                <input type="hidden" name="product_id[]" value="{{ $product->id }}">
                                <input type="hidden" value="{{ $product->has_variant }}" id="has_variant"/>
                                @foreach ($product->get_product_attributes as $key => $item)
                                    <tr class="align-middle">
                                        <td class="text-center">
                                            <i style="cursor:pointer;" class="remove_btn ri-close-circle-fill text-danger fs-18 d-block" title="Remove Variant"></i>
                                        </td>
                                        <td class="p-2">
                                            <input type="hidden" name="sku[{{$product->id}}][]" value="{{ $item->variant_sku }}">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="badge bg-info-transparent text-info border border-info-subtle font-monospace fs-11">
                                                    #{{ $item->variant_sku }}
                                                </span>
                                                <span class="fw-semibold text-dark fs-12">
                                                    {{ strtoupper($item->getAttributeNames()) }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="qty_section text-center p-2">
                                            <input type="number"
                                                   class="form-control form-control-sm text-center quantity qty_{{$product->id}}"
                                                   data-id="{{$product->id}}"
                                                   name="quantity[{{$product->id}}][]"
                                                   id="quantity_{{$key}}"
                                                   value="0"
                                                   min="0"
                                                   required>
                                        </td>
                                        <input type="hidden" class="sub_total_qty" name="sub_total_qty[{{$product->id}}]">
                                        <td class="purchase_cost_section text-center p-2">
                                            <input type="number"
                                                   class="form-control form-control-sm text-end purchase_cost prch_cost_{{$product->id}}"
                                                   data-id="{{$product->id}}"
                                                   name="purchase_cost[{{$product->id}}][]"
                                                   id="purchase_cost_{{$key}}"
                                                   value="{{ number_format($item->variant_purchase_cost, 2, '.', '') }}"
                                                   min="0"
                                                   step="0.01"
                                                   required>
                                            <input type="hidden" class="put_sub_toot" name="put_sub_toot[{{$product->id}}][]">
                                        </td>
                                        <input type="hidden" class="sub_total_purchase_cost">
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </td>
        <td class="align-middle text-center p-2" style="width: 140px;">
            <input type="number" class="form-control form-control-sm text-end fw-bold total" name="total[{{$product->id}}]" value="0.00" step="0.01" readonly required>
        </td>
        <td class="align-middle text-center" style="width: 45px;">
            <i style="cursor:pointer;" class="remove_btn ri-delete-bin-5-fill text-danger fs-18" title="Remove Product"></i>
        </td>
    </tr>
@else
    <tr class="item-row-template product_row align-middle">
        <td class="p-2">
            <input type="hidden" name="product_id[]" value="{{ $product->id }}">
            <input type="hidden" name="sku[{{ $product->id }}][]" value="{{ $product->sku }}">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($product->sku)
                    <span class="badge bg-info-transparent text-info border border-info-subtle font-monospace fs-11">
                        #{{ $product->sku }}
                    </span>
                @endif
                <strong class="text-dark fs-13">{{ $product->name }}</strong>
            </div>
        </td>
        <td class="qty_section text-center p-2" style="width: 140px;">
            <input type="number" class="form-control form-control-sm text-center quantity" name="quantity[{{$product->id}}][]" id="quantity" value="1" min="1" required>
        </td>
        <input type="hidden" class="sub_total_qty" name="sub_total_qty[{{$product->id}}]">
        <td class="purchase_cost_section text-center p-2" style="width: 150px;">
            <input type="number" class="form-control form-control-sm text-end purchase_cost" name="purchase_cost[{{$product->id}}][]" id="unit_cost" value="{{ sprintf('%.2f', $product->product_cost ?? 0) }}" min="0" step="0.01" required>
            <input type="hidden" class="put_sub_toot" name="put_sub_toot[{{$product->id}}][]">
        </td>
        <input type="hidden" class="sub_total_purchase_cost">
        <td class="text-center p-2" style="width: 140px;">
            <input type="number" class="form-control form-control-sm text-end fw-bold total" name="total[{{$product->id}}]" step="0.01" value="0.00" readonly required>
        </td>
        <td class="text-center" style="width: 45px;">
            <i style="cursor:pointer;" class="remove_btn ri-delete-bin-5-fill text-danger fs-18" title="Remove Product"></i>
        </td>
    </tr>
@endif

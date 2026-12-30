@extends('backEnd.layouts.master')

@section('title')
    Incomplete Orders
@endsection
@section('css')
    <style>
        @media (max-width: 576px) {
            .form-inline .form-control {
                display: inline-block;
                width: auto;
                vertical-align: middle;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('/') }}backEnd/assets/vendor/datetimepicker/bootstrap-datetimepicker.min.css">
@endsection
@section('body')

    <div class="card custom-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Incomplete Orders</h5>
        </div>
        <div class="card-body">

            <table class="table table-bordered table-striped">
                <thead>
                <tr>
                    <th style="width: 1%">SL.</th>
                    <th style="width: 10%">Date</th>
                    <th style="width: 20%">Customer Info</th>
                    <th style="width: 60%">Products</th>
                    <th style="width: 7%">Total</th>
                    <th>Note</th>
                    <th style="width: 2%">Actions</th>
                </tr>
                </thead>
                <tbody>
                @if ($data->count() > 0)
                    @foreach ($data as $i => $item)
                        <tr id="tr_{{ $item->id }}">

                            <td>{{ ++$i }}</td>
                            <td>
                                <span class="badge bg-info">{{ optional($item->get_store)->name }}</span> <br>
                                {{ date('d M, Y', strtotime($item->created_at)) }}<br>
                                {{ date('h:i:s A', strtotime($item->created_at)) }}
                            </td>

                            <td>
                                <span><strong>Name: </strong>{{ $item->customer_name }}</span>
                                <br>
                                <a href="tel:{{ $item->customer_phone }}"><span><strong>Phone:
                                                </strong>{{ $item->customer_phone }}</span>
                                </a>
                                <br>
                                <span><strong>Address:
                                            </strong>{{ $item->customer_address }}</span>
                            </td>

                            <td>
                                <?php
                                    $abandonedItems = json_decode($item->abandoned_item, true);
                                ?>

                                @foreach ($abandonedItems as $key => $abandoned_item)
                                    <?php
                                        $product = \App\Models\Product::find($abandoned_item['product_id']);
                                    ?>

                                    @if($product)
                                        <span class="text-danger fw-bold">{{ $abandoned_item['qty'] }}</span> x {{ $product->name }} <br>

                                        @php
                                            $pkgId = $abandoned_item['package_id'] ?? $abandoned_item['product_package_id'] ?? ($abandoned_item['attributes']['package_id'] ?? null);
                                            $pkgObj = $pkgId ? \App\Models\ProductPackage::find($pkgId) : null;
                                            $comboItems = $abandoned_item['combo_items'] ?? $abandoned_item['combo_variants'] ?? $abandoned_item['attributes']['combo_items'] ?? $abandoned_item['attributes']['combo_variants'] ?? [];
                                            $isCombo = filter_var($abandoned_item['is_combo'] ?? $abandoned_item['attributes']['is_combo'] ?? false, FILTER_VALIDATE_BOOLEAN) || (is_array($comboItems) && !empty($comboItems));
                                        @endphp
                                        @if ($isCombo)
                                            <span class="badge bg-primary ms-1">Combo</span>
                                        @endif
                                        @if($pkgObj)
                                            <small class="fw-bold text-success">
                                                Package: {{ $pkgObj->package_name }} ({{ max(1, (int) ($pkgObj->pkg_stock_out ?? 1)) }} pcs)
                                            </small><br>
                                        @endif

                                        @if (!empty($abandoned_item['attributes']) && is_array($abandoned_item['attributes']))
                                            @php
                                                $hiddenAttributes = ['sku', 'variant', 'variant_value', 'slug', 'image', 'package_id', 'package_name', 'combo_items', 'combo_variants', 'combo_products', 'is_combo'];
                                                $displayAttributes = collect($abandoned_item['attributes'])
                                                    ->reject(function ($value, $name) use ($hiddenAttributes) {
                                                        return $value === null || is_array($value) || is_object($value) || in_array(strtolower($name), $hiddenAttributes, true);
                                                    });

                                                if ($displayAttributes->isEmpty() && !empty($abandoned_item['attributes']['variant_value']) && is_string($abandoned_item['attributes']['variant_value'])) {
                                                    $attributeItemIds = array_filter(array_map('trim', explode(',', $abandoned_item['attributes']['variant_value'])));
                                                    $displayAttributes = \App\Models\AttributeItem::with('attribute')
                                                        ->whereIn('id', $attributeItemIds)
                                                        ->get()
                                                        ->mapWithKeys(function ($attributeItem) {
                                                            return [optional($attributeItem->attribute)->name ?? 'Attribute' => $attributeItem->name];
                                                        });
                                                }

                                            @endphp
                                            @if ($displayAttributes->isNotEmpty())
                                                <small class="fw-bold text-primary">
                                                    @foreach ($displayAttributes as $variant => $variantItem)
                                                        {{ $variant }}: {{ is_array($variantItem) ? implode(', ', array_filter($variantItem, 'is_scalar')) : $variantItem }}@if(!$loop->last), @endif
                                                    @endforeach
                                                </small>
                                                <br>
                                            @endif
                                            @if (!empty($comboItems) && is_array($comboItems))
                                                <div class="ps-2 border-start border-2 border-info mt-1">
                                                    @foreach ($comboItems as $ci)
                                                        @if (is_array($ci))
                                                            @php
                                                                $ciName = $ci['name'] ?? optional(\App\Models\Product::find($ci['product_id'] ?? null))->name ?? 'Combo Item';
                                                                $ciVariantText = $ci['variant_text'] ?? null;
                                                                if (!$ciVariantText && !empty($ci['attribute_item_ids']) && is_array($ci['attribute_item_ids'])) {
                                                                    $ciVariantText = \App\Models\AttributeItem::with('attribute')
                                                                        ->whereIn('id', $ci['attribute_item_ids'])
                                                                        ->get()
                                                                        ->map(fn ($ai) => (optional($ai->attribute)->name ? $ai->attribute->name . ': ' : '') . $ai->name)
                                                                        ->implode(', ');
                                                                }
                                                            @endphp
                                                            <small class="d-block text-muted"> &bull; {{ $ciName }}
                                                                @if ($ciVariantText)
                                                                    <span class="text-primary fw-semibold">({{ $ciVariantText }})</span>
                                                                @endif
                                                            </small>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        @endif
                                    @endif
                                @endforeach
                            </td>

                            <td>
                                {{ number_format($item->total, 2, '.', '') }}
                            </td>
                            <td>
                                <i class="ri-edit-line edit-note" style="cursor: pointer;" data-note="{{$item->note}}" data-id="{{$item->id}}"></i>
                                {{$item->note}}
                            </td>
                            <td class="text-center">
                                <a href="javascript:void(0);" data-id="{{ $item->id }}" title="Edit Order" class="badge bg-warning w-100 mb-1 edit-order-btn">
                                    <i class="ri-edit-line"></i> Edit Data
                                </a>
                                <a href="{{ route('incomplete.order.create', $item->id) }}" title="Create Order" class="badge bg-info w-100 mb-1">
                                    Create Order
                                </a>
                                <a href="{{ route('incomplete.order.delete', $item->id) }}" title="Delete Order" class="badge bg-danger w-100 mb-1"
                                   onclick="return confirm('Are you sure to delete this?')">
                                    Delete
                                </a>

                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="12" class="text-center text-danger font-weight-bold">No Data Found!</td>
                    </tr>
                @endif
                </tbody>
            </table>
            <div class="mt-3">
                {{ $data->links('backEnd.includes.paginate') }}
            </div>
        </div>
    </div>

    <div class="modal fade" id="note_modal" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="note_modal_modalTitle">Note</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('incomplete.order.note.update') }}" method="post">
                        @csrf
                        <input type="hidden" name="id" id="id_e">
                        <div class="form-group">
                            <textarea name="note" id="note" class="form-control mb-2"></textarea>
                            <input type="submit" class="btn btn-success" value="Submit">
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Incomplete Order Edit Modal --}}
    <div class="modal fade" id="edit_order_modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content" id="edit_order_modal_content">
                <div class="modal-body text-center p-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
@section('js')
    <script>
        $(document).ready(function () {
            // Setup CSRF Token for AJAX
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Edit Note Modal
            $(document).on('click', '.edit-note', function () {
                $('#id_e').val($(this).data('id'));
                $('#note').text($(this).data('note'));
                $('#note_modal').modal('show');
            });

            // Open Edit Incomplete Order Modal via AJAX
            $(document).on('click', '.edit-order-btn', function () {
                var orderId = $(this).data('id');
                var editUrl = "{{ route('incomplete.order.edit', ':id') }}".replace(':id', orderId);

                $('#edit_order_modal_content').html(`
                    <div class="modal-body text-center p-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 mb-0">Loading Order Details...</p>
                    </div>
                `);

                $('#edit_order_modal').modal('show');

                $.ajax({
                    url: editUrl,
                    type: 'GET',
                    success: function (res) {
                        if (res.status === 'success') {
                            $('#edit_order_modal_content').html(res.html);
                            recalculateTotals();
                        } else {
                            alert('Failed to load order details.');
                        }
                    },
                    error: function () {
                        alert('Something went wrong while fetching order data.');
                    }
                });
            });

            // Add Product Row in Modal
            $(document).on('change', '#modal_add_product_select', function () {
                var productId = $(this).val();
                if (!productId) return;

                $.ajax({
                    url: "{{ route('incomplete.order.get_product_row') }}",
                    type: 'POST',
                    data: { product_id: productId },
                    success: function (res) {
                        if (res.status === 'success') {
                            $('#empty_product_row').remove();
                            $('#modal_product_tbody').append(res.html);
                            $('#modal_add_product_select').val('');
                            recalculateTotals();
                        }
                    },
                    error: function () {
                        alert('Failed to add product.');
                    }
                });
            });

            // Remove Product Row
            $(document).on('click', '.remove-product-btn', function () {
                $(this).closest('tr').remove();
                if ($('#modal_product_tbody tr').length === 0) {
                    $('#modal_product_tbody').html(`
                        <tr id="empty_product_row">
                            <td colspan="5" class="text-center text-danger">No products in this order.</td>
                        </tr>
                    `);
                }
                recalculateTotals();
            });

            // Update row total and recalculate when Qty or Price changes
            $(document).on('input change', '.qty-input, .price-input', function () {
                var $row = $(this).closest('tr');
                var qty = parseFloat($row.find('.qty-input').val()) || 0;
                var price = parseFloat($row.find('.price-input').val()) || 0;
                var total = (qty * price).toFixed(2);
                $row.find('.row-total').text(total);
                recalculateTotals();
            });

            // Recalculate on Shipping or Discount change
            $(document).on('input change', '.calc-field', function () {
                recalculateTotals();
            });

            // Handle Package Selection Change
            $(document).on('change', '.incomplete-package-select', function () {
                var $row = $(this).closest('tr');
                var pkgPrice = parseFloat($(this).find('option:selected').data('price'));
                if (!isNaN(pkgPrice)) {
                    $row.find('.price-input').val(pkgPrice.toFixed(2));
                    var qty = parseFloat($row.find('.qty-input').val()) || 0;
                    $row.find('.row-total').text((qty * pkgPrice).toFixed(2));
                    recalculateTotals();
                }
            });

            // Handle Variant Selection Change via AJAX
            $(document).on('change', '.variant-choice', function () {
                var $row = $(this).closest('tr');
                var productId = $(this).data('product-id');
                var selectedAttrIds = [];

                $row.find('.variant-choice:checked').each(function () {
                    selectedAttrIds.push($(this).val());
                });

                $.ajax({
                    url: "{{ route('incomplete.order.get_variant_details') }}",
                    type: 'POST',
                    data: {
                        product_id: productId,
                        attribute_ids: selectedAttrIds
                    },
                    success: function (res) {
                        if (res.status === 'success') {
                            if (res.price !== null && res.price !== undefined) {
                                $row.find('.price-input').val(parseFloat(res.price).toFixed(2));
                            }
                            if (res.sku) {
                                $row.find('.row-sku').text(res.sku);
                            }
                            var qty = parseFloat($row.find('.qty-input').val()) || 0;
                            var price = parseFloat($row.find('.price-input').val()) || 0;
                            $row.find('.row-total').text((qty * price).toFixed(2));
                            recalculateTotals();
                        }
                    }
                });
            });

            // Recalculate Subtotal and Grand Total
            function recalculateTotals() {
                var subtotal = 0;
                $('#modal_product_tbody tr.product-row').each(function () {
                    var qty = parseFloat($(this).find('.qty-input').val()) || 0;
                    var price = parseFloat($(this).find('.price-input').val()) || 0;
                    subtotal += (qty * price);
                });

                $('#modal_subtotal').val(subtotal.toFixed(2));

                var shippingCost = parseFloat($('#modal_shipping_cost').val()) || 0;
                var discount = parseFloat($('#modal_discount').val()) || 0;
                var grandTotal = Math.max(0, subtotal + shippingCost - discount);

                $('#modal_grand_total').val(grandTotal.toFixed(2));
            }

            // Submit Edit Order Form via AJAX
            $(document).on('submit', '#edit_incomplete_order_form', function (e) {
                e.preventDefault();
                var $form = $(this);
                var $btn = $('#btn_save_edit_order');

                $btn.prop('disabled', true);
                $btn.find('.spinner-border').removeClass('d-none');

                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    success: function (res) {
                        if (res.status === 'success') {
                            $('#edit_order_modal').modal('hide');
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: res.message,
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then(function () {
                                    location.reload();
                                });
                            } else if (typeof toastr !== 'undefined') {
                                toastr.success(res.message);
                                setTimeout(function () { location.reload(); }, 1000);
                            } else {
                                alert(res.message);
                                location.reload();
                            }
                        } else {
                            alert(res.message || 'Update failed.');
                            $btn.prop('disabled', false);
                            $btn.find('.spinner-border').addClass('d-none');
                        }
                    },
                    error: function (xhr) {
                        var errMsg = 'Failed to update order.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errMsg = xhr.responseJSON.message;
                        }
                        alert(errMsg);
                        $btn.prop('disabled', false);
                        $btn.find('.spinner-border').addClass('d-none');
                    }
                });
            });
        });
    </script>
@endsection

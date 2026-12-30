@extends('backEnd.layouts.master')

@section('title')
    Product Combo Edit
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/summernote/summernote-lite.min.css') }}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">Edit Product Combo</div>
            <a href="{{ route('combo-product.index') }}" class="btn btn-sm btn-danger"><i class="ti ti-chevron-left"></i>
                Back</a>
        </div>
        <div class="card-body">
            <form action="{{ route('combo-product.update', $product->id) }}" method="post" enctype="multipart/form-data">
                @csrf

                <div class="row">
                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="name">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name"
                                value="{{ $product->name }}" required>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="category_ids">Product Category(s) <span class="text-danger">*</span></label>
                            <select name="category_ids[]" id="category_ids" class="form-control select2" multiple required
                                data-placeholder="-- Select Categories --">
                                @php
                                    $comboCatIds = is_array($product->category_ids)
                                        ? $product->category_ids
                                        : json_decode($product->category_ids ?? '[]', true) ?? [];
                                    $comboCatIds = array_map('strval', (array) $comboCatIds);
                                    $renderCatOptionsEdit = function ($cats, $parentId = null, $level = 0) use (&$renderCatOptionsEdit, $comboCatIds) {
                                        $html = '';
                                        foreach ($cats->where('parent_id', $parentId) as $cat) {
                                            $prefix = $level > 0 ? str_repeat('— ', $level) . '↳ ' : '';
                                            $selected = in_array((string) $cat->id, $comboCatIds) ? 'selected' : '';
                                            $html .=
                                                '<option value="' .
                                                $cat->id .
                                                '" ' .
                                                $selected .
                                                '>' .
                                                $prefix .
                                                e($cat->name) .
                                                '</option>';
                                            $html .= $renderCatOptionsEdit($cats, $cat->id, $level + 1);
                                        }
                                        return $html;
                                    };
                                @endphp
                                {!! $renderCatOptionsEdit($categories) !!}
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="sku">SKU <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sku" name="sku"
                                value="{{ $product->sku }}" required>
                            <span class="text-danger" id="error_msg"></span>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="combo_products">Combo Products <span class="text-danger">*</span></label>
                            <select id="combo_products" name="combo_products[]" class="form-control select2" multiple
                                data-placeholder="-- Select Products --">
                                @php
                                    $selectedCombos = $product->get_combo_products->pluck('product_id')->toArray();
                                @endphp
                                @foreach ($allProducts->whereNull('combo_products') as $prod)
                                    @php
                                        $comboDefaultPrice = $prod->sale_price > 0
                                            ? $prod->sale_price
                                            : ($prod->regular_price > 0
                                                ? $prod->regular_price
                                                : (optional($prod->get_product_attributes->first())->variant_price ?? 0));
                                        $isVariantProd = !empty($prod->has_variant) || $prod->get_product_attributes->isNotEmpty();
                                    @endphp
                                    <option value="{{ $prod->id }}"
                                        data-sale_price="{{ $comboDefaultPrice }}"
                                        data-has-variant="{{ $isVariantProd ? 1 : 0 }}"
                                        {{ in_array($prod->id, $selectedCombos) ? 'selected' : '' }}>
                                        {{ $prod->name }}{{ $isVariantProd ? ' (Variant)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if (isset($stores) && $stores->count())
                        @php
                            $selectedStoreIds = is_array($product->store_ids)
                                ? $product->store_ids
                                : json_decode($product->store_ids ?? '[]', true) ?? [];
                            $selectedStoreIds = array_map('intval', (array) $selectedStoreIds);
                        @endphp
                        <div class="col-md-6 col-12">
                            <div class="mb-3">
                                <label for="store_ids">Assign to Stores <small class="text-muted">(empty = all
                                        stores)</small></label>
                                <select class="form-select select2" name="store_ids[]" id="store_ids" multiple
                                    data-placeholder="-- Select Stores --">
                                    @foreach ($stores as $store)
                                        <option value="{{ $store->id }}"
                                            {{ in_array($store->id, $selectedStoreIds) ? 'selected' : '' }}>
                                            {{ $store->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="delivery_text">Delivery Text / Note</label>
                            <input type="text" class="form-control" name="delivery_text" id="delivery_text"
                                value="{{ $product->delivery_text }}"
                                placeholder="e.g., Delivery within 2-3 days across Bangladesh">
                            <small class="text-muted">Custom shipping info shown on product page</small>
                        </div>
                    </div>

                    @php
                        $selectedTags = is_array($product->product_tag)
                            ? $product->product_tag
                            : array_filter(array_map('trim', explode(',', $product->product_tag ?? '')));
                    @endphp
                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="product_tag">Product Tag / Badge</label>
                            <select class="form-select select2" name="product_tag[]" id="product_tag" multiple
                                data-tags="true" data-placeholder="-- Select or type badges --">
                                @foreach (['New Arrival', 'Best Selling', 'Trending', 'Hot Deal', 'Featured', 'Special Offer'] as $tag)
                                    <option value="{{ $tag }}"
                                        {{ in_array($tag, $selectedTags) ? 'selected' : '' }}>{{ $tag }}</option>
                                @endforeach
                                @foreach ($selectedTags as $tag)
                                    @if (!in_array($tag, ['New Arrival', 'Best Selling', 'Trending', 'Hot Deal', 'Featured', 'Special Offer']))
                                        <option value="{{ $tag }}" selected>{{ $tag }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <small class="text-muted">Choose predefined badges or type custom badges</small>
                        </div>
                    </div>

                    @php
                        $selectedRelatedIds = is_array($product->related_products)
                            ? $product->related_products
                            : json_decode($product->related_products ?? '[]', true) ?? [];
                        $selectedRelatedIds = array_map('intval', (array) $selectedRelatedIds);
                    @endphp
                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="related_products">Related Products</label>
                            <select class="form-select select2" name="related_products[]" id="related_products" multiple
                                data-placeholder="-- Select Related Products --">
                                @if (isset($relatedProducts))
                                    @foreach ($relatedProducts as $p)
                                        <option value="{{ $p->id }}"
                                            {{ in_array($p->id, $selectedRelatedIds) ? 'selected' : '' }}>
                                            {{ $p->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                            <small class="text-muted">Select products to show as related recommendations</small>
                        </div>
                    </div>
                </div>

                <!-- Combo Products Table -->
                <div id="combo_products_list" class="mb-3">
                    <table class="table text-nowrap table-bordered border-primary">
                        <thead class="table-light">
                            <tr>
                                <th>Product Name</th>
                                <th>Sale Price</th>
                                <th>Discount Price</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="combo_table_body">
                            @foreach ($product->get_combo_products as $combo)
                                <tr data-id="{{ $combo->product_id }}">
                                    <td>
                                        {{ $combo->product->name ?? 'N/A' }}
                                        @if ($combo->product && (!empty($combo->product->has_variant) || $combo->product->get_product_attributes->isNotEmpty()))
                                            <span class="badge bg-info-transparent ms-1">Variant</span>
                                        @endif
                                        <input type="hidden" name="combo_product_id[]" value="{{ $combo->product_id }}">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control combo_sale_price"
                                            name="combo_sale_price[{{ $combo->product_id }}]"
                                            value="{{ $combo->sale_price }}" readonly>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control combo_discount_price"
                                            name="combo_discount_price[{{ $combo->product_id }}]"
                                            value="{{ $combo->discount_price }}">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm remove-combo">×</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <th>Total</th>
                                <th id="total_sale_price">0.00</th>
                                <th id="total_discount_price">0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>

                    <!-- Hidden Inputs for Controller -->
                    <input type="hidden" name="regular_price" id="input_total_sale_price" value="0">
                    <input type="hidden" name="sale_price" id="input_total_discount_price" value="0">
                </div>

                <div class="mb-3">
                    <label for="description">Product Description</label>
                    <textarea name="description" id="description" class="summernote">{{ $product->description }}</textarea>
                </div>

                <!-- Media & Images -->
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="image" class="form-label">Feature Image</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        @if ($product->image)
                            <div class="mt-2" id="current_feature_image">
                                <img src="{{ Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : asset($product->image) }}"
                                    class="img-thumbnail rounded" style="max-height:80px;" alt="Feature Image">
                                <label class="text-danger small d-block mt-1">
                                    <input type="checkbox" name="remove_image" id="remove_image" value="1"> Remove
                                </label>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label for="hover_image" class="form-label">Hover Image</label>
                        <input type="file" class="form-control" id="hover_image" name="hover_image"
                            accept="image/*">
                        @if ($product->hover_image)
                            <div class="mt-2" id="current_hover_image">
                                <img src="{{ Str::startsWith($product->hover_image, ['http://', 'https://']) ? $product->hover_image : asset($product->hover_image) }}"
                                    class="img-thumbnail rounded" style="max-height:80px;" alt="Hover Image">
                                <label class="text-danger small d-block mt-1">
                                    <input type="checkbox" name="remove_hover_image" id="remove_hover_image"
                                        value="1"> Remove
                                </label>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label for="image_gallery" class="form-label">Image Gallery <small class="text-muted">(Add
                                more)</small></label>
                        <input type="file" class="form-control" id="image_gallery" name="image_gallery[]" multiple
                            accept="image/*">
                        @php
                            $galleryImages = is_array($product->image_gallery)
                                ? $product->image_gallery
                                : json_decode($product->image_gallery ?? '[]', true) ?? [];
                        @endphp
                        @if (!empty($galleryImages))
                            <div class="d-flex flex-wrap gap-2 mt-2" id="gallery-container">
                                @foreach ($galleryImages as $gUrl)
                                    <div class="position-relative d-inline-block border rounded p-1 gallery-item"
                                        style="background:#f8f9fa;">
                                        <img src="{{ Str::startsWith($gUrl, ['http://', 'https://']) ? $gUrl : asset($gUrl) }}"
                                            class="rounded" style="width:55px;height:55px;object-fit:cover;"
                                            alt="Gallery">
                                        <input type="hidden" name="existing_gallery[]" value="{{ $gUrl }}">
                                        <button type="button"
                                            class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0 rounded-circle remove-gallery-btn"
                                            style="width:18px;height:18px;font-size:10px;line-height:1;transform:translate(30%,-30%);"
                                            title="Remove">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="1" {{ $product->status == 1 ? 'selected' : '' }}>Published</option>
                            <option value="0" {{ $product->status == 0 ? 'selected' : '' }}>Unpublished</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3 text-center mt-3">
                    <input type="submit" class="btn btn-success" value="Update Product Combo">
                </div>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('backEnd/assets/libs/select2/select2.min.js') }}"></script>
    <script src="{{ asset('backEnd/assets/libs/summernote/summernote-lite.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            // Summernote & Select2
            $('.summernote').summernote({
                height: 300,
                callbacks: {
                    onImageUpload: function(files) {
                        const $editor = $(this);
                        for (let i = 0; i < files.length; i++) {
                            let formData = new FormData();
                            formData.append('image', files[i]);
                            formData.append('_token', '{{ csrf_token() }}');
                            $.ajax({
                                url: '{{ route("admin.product.upload_description_image") }}',
                                type: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res && res.url) {
                                        $editor.summernote('insertImage', res.url);
                                    }
                                }
                            });
                        }
                    }
                }
            });
            $('.select2').select2();

            // Calculate totals
            function calculateTotals() {
                let totalSale = 0,
                    totalDiscount = 0;
                $('.combo_sale_price').each(function() {
                    totalSale += parseFloat($(this).val()) || 0;
                });
                $('.combo_discount_price').each(function() {
                    totalDiscount += parseFloat($(this).val()) || 0;
                });

                $('#total_sale_price').text(totalSale.toFixed(2));
                $('#total_discount_price').text(totalDiscount.toFixed(2));
                $('#input_total_sale_price').val(totalSale.toFixed(2));
                $('#input_total_discount_price').val(totalDiscount.toFixed(2));
            }
            calculateTotals();

            // On discount change
            $(document).on('input', '.combo_discount_price', calculateTotals);

            // Remove combo row
            $(document).on('click', '.remove-combo', function() {
                let row = $(this).closest('tr');
                let prodId = row.data('id').toString();
                row.remove();

                // Remove from dropdown
                let comboSelect = $('#combo_products');
                let current = comboSelect.val() || [];
                comboSelect.val(current.filter(id => id !== prodId)).trigger('change');

                calculateTotals();
            });

            // Add new combo rows when dropdown changes
            $('#combo_products').on('change', function() {
                let selectedIds = ($(this).val() || []).map(id => parseInt(id));

                selectedIds.forEach(function(id) {
                    if ($('#combo_table_body').find(`tr[data-id="${id}"]`).length === 0) {
                        let option = $('#combo_products option[value="' + id + '"]');
                        let name = option.text();
                        let salePrice = parseFloat(option.data('sale_price')) || 0;

                        $('#combo_table_body').append(`
                        <tr data-id="${id}">
                            <td>${name}<input type="hidden" name="combo_product_id[]" value="${id}"></td>
                            <td><input type="number" class="form-control combo_sale_price" name="combo_sale_price[${id}]" value="${salePrice}" readonly></td>
                            <td><input type="number" class="form-control combo_discount_price" name="combo_discount_price[${id}]" value="${salePrice}"></td>
                            <td><button type="button" class="btn btn-danger btn-sm remove-combo">×</button></td>
                        </tr>
                    `);
                    }
                });

                // Remove rows that are no longer selected
                $('#combo_table_body tr').each(function() {
                    let rowId = $(this).data('id').toString();
                    if (!selectedIds.includes(parseInt(rowId))) {
                        $(this).remove();
                    }
                });

                calculateTotals();
            });

            // Product Tag Select2 with tags
            $('#product_tag').select2({
                tags: true,
                tokenSeparators: [',']
            });

            // Gallery image remove
            $(document).on('click', '.remove-gallery-btn', function() {
                $(this).closest('.gallery-item').remove();
            });

            // Feature image remove
            $('#remove_image').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#current_feature_image').hide();
                } else {
                    $('#current_feature_image').show();
                }
            });

            // Hover image remove
            $('#remove_hover_image').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#current_hover_image').hide();
                } else {
                    $('#current_hover_image').show();
                }
            });
        });
    </script>
@endsection

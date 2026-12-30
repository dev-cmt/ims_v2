@extends('backEnd.layouts.master')

@section('title')
    Product Combo Create
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/summernote/summernote-lite.min.css') }}">
@endsection

@section('body')

    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Product-combo Create
            </div>
            <div class="prism-toggle">
                <a href="{{ route('combo-product.index') }}" class="btn btn-sm btn-danger"><i class="ti ti-chevron-left"></i> Back</a>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('combo-product.store') }}" method="post" enctype="multipart/form-data">
                @csrf

                <div class="row">
                    <!-- Left Column -->
                    <div class="col-md-6 col-12">
                        <!-- Product Name -->
                        <div class="mb-3">
                            <label for="name">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <!-- Categories -->
                        <div class="mb-3">
                            <label for="category_ids">Product Category(s) <span class="text-danger">*</span></label>
                            <select name="category_ids[]" id="category_ids" class="form-control select2" multiple required data-placeholder="-- Select Categories --">
                                @php
                                    $renderCatOptions = function($cats, $parentId = null, $level = 0) use (&$renderCatOptions) {
                                        $html = '';
                                        foreach ($cats->where('parent_id', $parentId) as $cat) {
                                            $prefix = $level > 0 ? str_repeat('— ', $level) . '↳ ' : '';
                                            $html .= '<option value="' . $cat->id . '">' . $prefix . e($cat->name) . '</option>';
                                            $html .= $renderCatOptions($cats, $cat->id, $level + 1);
                                        }
                                        return $html;
                                    };
                                @endphp
                                {!! $renderCatOptions($categories) !!}
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <!-- SKU -->
                        <div class="mb-3">
                            <label for="sku">SKU <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sku" name="sku" required>
                            <span class="text-danger" id="error_msg"></span>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="col-md-6 col-12">
                        <!-- Combo Products -->
                        <div class="mb-3">
                            <label for="combo_products">Combo Products <span class="text-danger">*</span></label>
                            <select name="combo_products[]" id="combo_products" class="form-control select2" multiple required data-placeholder="-- Select Products --">
                                @foreach($allProducts->whereNull('combo_products') as $prod)
                                    @php
                                        $comboDefaultPrice = $prod->sale_price > 0
                                            ? $prod->sale_price
                                            : ($prod->regular_price > 0
                                                ? $prod->regular_price
                                                : (optional($prod->get_product_attributes->first())->variant_price ?? 0));
                                        $isVariantProd = !empty($prod->has_variant) || $prod->get_product_attributes->isNotEmpty();
                                    @endphp
                                    <option value="{{ $prod->id }}"
                                        data-id="{{ $prod->id }}"
                                        data-name="{{ $prod->name }}{{ $isVariantProd ? ' (Variant)' : '' }}"
                                        data-sale_price="{{ $comboDefaultPrice }}"
                                        data-has-variant="{{ $isVariantProd ? 1 : 0 }}"
                                    >{{ $prod->name }}{{ $isVariantProd ? ' (Variant)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if(isset($stores) && $stores->count())
                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="store_ids">Assign to Stores <small class="text-muted">(empty = all stores)</small></label>
                            <select class="form-select select2" name="store_ids[]" id="store_ids" multiple data-placeholder="-- Select Stores --">
                                @foreach($stores as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @endif

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="delivery_text">Delivery Text / Note</label>
                            <input type="text" class="form-control" name="delivery_text" id="delivery_text"
                                placeholder="e.g., Delivery within 2-3 days across Bangladesh">
                            <small class="text-muted">Custom shipping info shown on product page</small>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="product_tag">Product Tag / Badge</label>
                            <select class="form-select select2" name="product_tag[]" id="product_tag" multiple data-tags="true" data-placeholder="-- Select or type badges --">
                                <option value="New Arrival">New Arrival</option>
                                <option value="Best Selling">Best Selling</option>
                                <option value="Trending">Trending</option>
                                <option value="Hot Deal">Hot Deal</option>
                                <option value="Featured">Featured</option>
                                <option value="Special Offer">Special Offer</option>
                            </select>
                            <small class="text-muted">Choose predefined badges or type custom badges</small>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="mb-3">
                            <label for="related_products">Related Products</label>
                            <select class="form-select select2" name="related_products[]" id="related_products" multiple data-placeholder="-- Select Related Products --">
                                @if(isset($relatedProducts))
                                    @foreach($relatedProducts as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                            <small class="text-muted">Select products to show as related recommendations</small>
                        </div>
                    </div>
                </div>

                <div id="combo_products_list" class="mb-3" style="display:none;">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Sale Price</th>
                                <th>Discount Price</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="1" class="text-end">Totals</th>
                                <th id="total_sale_price">0.00</th>
                                <th id="total_discount_price">0.00</th>
                                <input type="hidden" name="price" id="input_total_sale_price" value="0">
                                <input type="hidden" name="sale_price" id="input_total_discount_price" value="0">
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Description -->
                <div class="mb-3">
                    <label for="description">Product Description</label>
                    <textarea name="description" id="description" class="summernote"></textarea>
                </div>

                <!-- Images & Media -->
                <div class="row">
                    <div class="mb-3 col-md-4">
                        <label for="image">Feature Image</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    </div>
                    <div class="mb-3 col-md-4">
                        <label for="hover_image">Hover Image</label>
                        <input type="file" class="form-control" id="hover_image" name="hover_image" accept="image/*">
                        <small class="text-muted">Shown when hovering over the product image</small>
                    </div>
                    <div class="mb-3 col-md-4">
                        <label for="image_gallery">Image Gallery <small class="text-muted">(Multiple)</small></label>
                        <input type="file" class="form-control" id="image_gallery" name="image_gallery[]" multiple accept="image/*">
                        <small class="text-muted">Select multiple images for the gallery</small>
                    </div>
                    <div class="mb-3 col-md-6">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="1">Published</option>
                            <option value="0">Unpublished</option>
                        </select>
                    </div>
                </div>

                <!-- Submit -->
                <div class="mb-3 text-center mt-3">
                    <input type="submit" class="btn btn-success" id="form_add_btn" value="Add Product Combo">
                </div>
            </form>
        </div>
    </div>

@endsection

@section('js')
    <!-- Sweetalerts JS -->
    <script src="{{ asset('backEnd/assets/libs/select2/select2.min.js') }}"></script>
    <script src="{{ asset('backEnd/assets/libs/summernote/summernote-lite.min.js') }}"></script>


    <script>
        $(document).ready(function () {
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

            // SKU AJAX Check
            $('#sku').on('keyup', function () {
                let CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
                $.post('{{ route("admin.product.sku_check") }}', {_token: CSRF_TOKEN, sku: $(this).val()}, function(data) {
                    if (data == 'found') {
                        $('#form_add_btn').prop('disabled', true);
                        $('#error_msg').text('SKU Already Exists!');
                    } else {
                        $('#form_add_btn').prop('disabled', false);
                        $('#error_msg').empty();
                    }
                });
            });

            // Combo Products Table
            function updateComboTable() {
                let selected = $('#combo_products').val() || [];
                let tbody = $('#combo_products_list tbody');
                tbody.empty();

                if (selected.length > 0) $('#combo_products_list').show();
                else $('#combo_products_list').hide();

                selected.forEach(function(id) {
                    let option = $('#combo_products option[value="'+id+'"]');
                    let name = option.data('name');
                    let salePrice = parseFloat(option.data('sale_price')) || 0;

                    let row = `<tr>
                        <td>${name}<input type="hidden" name="combo_product_id[]" value="${id}"></td>
                        <td><input type="number" name="combo_sale_price[${id}]" class="form-control combo_sale_price" value="${salePrice}" min="0" readonly></td>
                        <td><input type="number" name="combo_discount_price[${id}]" class="form-control combo_discount_price" value="${salePrice}" min="0"></td>
                    </tr>`;
                    tbody.append(row);
                });

                calculateTotals();
            }

            function calculateTotals() {
                let totalSale = 0, totalDiscount = 0;

                $('.combo_sale_price').each(function(){ totalSale += parseFloat($(this).val()) || 0; });
                $('.combo_discount_price').each(function(){ totalDiscount += parseFloat($(this).val()) || 0; });

                $('#total_sale_price').text(totalSale.toFixed(2));
                $('#total_discount_price').text(totalDiscount.toFixed(2));

                $('#input_total_sale_price').val(totalSale.toFixed(2));
                $('#input_total_discount_price').val(totalDiscount.toFixed(2));
            }

            $('#combo_products').on('change', updateComboTable);
            $(document).on('input', '.combo_discount_price', calculateTotals);
        });
    </script>
@endsection

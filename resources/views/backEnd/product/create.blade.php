@extends('backEnd.layouts.master')
@section('title') Products - Create @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/bootstrap-select-1.13/css/bootstrap-select.min.css')}}" rel="stylesheet"/>
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
    <link href="{{asset('backEnd/assets/libs/summernote/summernote-lite.min.css')}}" rel="stylesheet"/>
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <style>
        .section-card {
            border-left: 4px solid var(--primary-color, #6259ca);
            margin-bottom: 1.5rem;
        }
        .section-card .card-header {
            background: rgba(98,89,202,.07);
            font-weight: 600;
            font-size: .95rem;
            letter-spacing: .01em;
        }
        .sku-duplicate {
            border: 2px solid red !important;
            background: #ffecec;
        }
        .attr-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            transition: all 0.2s ease;
        }
        .attr-card.active {
            border-color: #6259ca;
            background: #ffffff;
            box-shadow: 0 2px 4px rgba(98, 89, 202, 0.08);
        }
        .attr-img-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px;
            min-width: 150px;
        }
    </style>
@endsection

@section('body')

<div class="row">
    <div class="col-md-12">
        <form action="{{ route('product.store') }}" method="POST" enctype="multipart/form-data" id="product-form">
            @csrf

            {{-- Page Header --}}
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="mb-0 fw-bold"><i class="ri-add-box-line me-2 text-primary"></i>Create Product</h5>
                <div class="d-flex gap-2">
                    <a href="{{ route('product.index') }}" class="btn btn-sm btn-light border"><i class="ti ti-chevron-left"></i> Back</a>
                    <button type="submit" class="btn btn-sm btn-success"><i class="ri-save-line me-1"></i>Save Product</button>
                </div>
            </div>

            <div class="row g-3">

                {{-- LEFT COLUMN --}}
                <div class="col-xl-8">

                    {{-- Card: Basic Info --}}
                    <div class="card custom-card section-card">
                        <div class="card-header"><i class="ri-information-line me-2"></i>Basic Information</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="name">Product Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" id="name" placeholder="Enter product name" required>
                                    <span class="text-danger small" id="name_error_msg"></span>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="description">Description</label>
                                    <textarea class="form-control summernote" name="description" id="description"></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="delivery_text">Delivery Text / Note</label>
                                    <input type="text" class="form-control" name="delivery_text" id="delivery_text"
                                        placeholder="e.g., Delivery within 2-3 days across Bangladesh">
                                    <small class="text-muted">Custom shipping info shown on product page</small>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="expire_date">Expire Date</label>
                                    <input type="text" class="form-control" name="expire_date" id="expire_date" placeholder="DD-MM-YYYY">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Card: Pricing & Stock --}}
                    <div class="card custom-card section-card">
                        <div class="card-header"><i class="ri-price-tag-3-line me-2"></i>Pricing & Stock</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Regular Price <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" name="regular_price" id="regular_price" placeholder="0" value="0" required>
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Sale Price</label>
                                    <input type="number" step="0.01" class="form-control" name="sale_price" id="sale_price" placeholder="0" value="0">
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Wholesale Price <small class="text-muted">(optional)</small></label>
                                    <input type="number" step="0.0001" class="form-control" name="wholesale_price" id="wholesale_price" placeholder="0.00">
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Min. Wholesale Qty <small class="text-muted">(optional)</small></label>
                                    <input type="number" class="form-control" name="min_wholesale_qty" id="min_wholesale_qty" placeholder="e.g. 10" min="1">
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Purchase Price <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" name="product_cost" id="product_cost" placeholder="0" value="0" required>
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">SKU <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="sku" id="sku" placeholder="Auto-generated from product name" required>
                                    <span class="text-danger small" id="error_msg"></span>
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Stock Out Threshold <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="stock_out" id="stock_out" placeholder="1" min="1" value="1" required>
                                </div>
                                <div class="col-md-4 col-6">
                                    <label class="form-label">Alert Quantity <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="alert_quantity" placeholder="5" value="5" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Weight (kg)</label>
                                    <input type="number" step="0.01" class="form-control" name="weight" placeholder="0" value="0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tax (%)</label>
                                    <input type="number" step="0.01" class="form-control" name="tax" placeholder="0" value="0">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Card: Attributes / Variants & Packages --}}
                    <div class="card custom-card section-card" id="product-attributes">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span><i class="ri-list-settings-line me-2"></i>Attributes / Packages</span>
                                <span class="badge bg-secondary" id="mode-badge-label">Single / Optional</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <small class="text-warning d-none" id="variant-package-lock-note">
                                    <i class="ri-lock-line"></i> Uncheck variants to switch to Package
                                </small>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="has_package" id="enable_package" value="1"
                                           {{ old('has_package') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="enable_package">Switch Package</label>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="attributes-section-body">
                                <input type="hidden" name="v_price" id="v_price">
                                <input type="hidden" name="v_prod_name" id="v_prod_name">
                                <input type="hidden" name="m_sku" id="m_sku">

                            {{-- Attributes Grid --}}
                            <div class="row g-3" id="attributes-grid">
                                @foreach ($attributes as $attribute)
                                    <div class="col-md-6 col-lg-6 col-xxl-3">
                                        <div class="attr-card p-2" id="attr_card_{{ $attribute->id }}">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input attr-checkbox" type="checkbox"
                                                           id="attr_check_{{ $attribute->id }}"
                                                           data-attr-id="{{ $attribute->id }}"
                                                           data-has-image="{{ $attribute->has_image ? 1 : 0 }}"
                                                           data-attr-name="{{ $attribute->name }}">
                                                    <label class="form-check-label fw-bold cursor-pointer text-dark" for="attr_check_{{ $attribute->id }}">
                                                        {{ $attribute->name }}
                                                    </label>
                                                </div>
                                                <button type="button" class="btn btn-primary btn-sm py-0 px-2 fs-11 add-attr-item-btn"
                                                        data-attribute-id="{{ $attribute->id }}"
                                                        data-attribute-name="{{ $attribute->name }}">
                                                    + Add Item
                                                </button>
                                            </div>
                                            <select name="attribute[{{ $attribute->id }}][]"
                                                    id="attr_select_{{ $attribute->id }}"
                                                    class="form-control select2-attribute"
                                                    multiple
                                                    disabled
                                                    data-attr-id="{{ $attribute->id }}"
                                                    data-has-image="{{ $attribute->has_image ? 1 : 0 }}"
                                                    data-attr-name="{{ $attribute->name }}"
                                                    data-placeholder="Select attribute">
                                                @foreach ($attribute->get_items as $item)
                                                    <option value="{{ $item->id }}" data-name="{{ $item->name }}">{{ $item->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Attribute Images Section (e.g. Color Images) --}}
                            <div id="attribute-images-container" class="mt-3"></div>

                                {{-- Combinations Table Section --}}
                                <div id="attribute-table-put" class="mt-3"></div>
                            </div>

                            @include('backEnd.product.partials.packages', ['isPackageActive' => (bool) old('has_package')])
                        </div>
                    </div>

                </div>{{-- /LEFT --}}

                {{-- RIGHT COLUMN --}}
                <div class="col-xl-4">

                    {{-- Card: Organisation --}}
                    <div class="card custom-card section-card">
                        <div class="card-header"><i class="ri-folder-settings-line me-2"></i>Organisation</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="category_ids">Category(s) <span class="text-danger">*</span></label>
                                <select class="form-select select2" name="category_ids[]" id="category_ids" multiple required
                                        data-placeholder="-- Select Categories --">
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

                            <div class="mb-3">
                                <label class="form-label" for="parent_id">Product Parent</label>
                                <select class="form-select select2" name="parent_id" id="parent_id">
                                    <option value="0">-- No Parent --</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="related_products">Related Products</label>
                                <select class="form-select select2" name="related_products[]" id="related_products" multiple data-placeholder="-- Select Related Products --">
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Select products to show as related recommendations</small>
                            </div>

                            @if(isset($stores) && $stores->count())
                            <div class="mb-3">
                                <label class="form-label" for="store_ids">Assign to Stores <small class="text-muted">(empty = all stores)</small></label>
                                <select class="form-select select2" name="store_ids[]" id="store_ids" multiple>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- Card: Media --}}
                    <div class="card custom-card section-card">
                        <div class="card-header"><i class="ri-image-2-line me-2"></i>Media / Images</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Feature Image</label>
                                    <input type="file" class="form-control" name="image" accept="image/*">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Hover Image</label>
                                    <input type="file" class="form-control" name="hover_image" accept="image/*">
                                    <small class="text-muted">Shown when hovering over the product image</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Image Gallery <small class="text-muted">(Multiple)</small></label>
                                    <input type="file" class="form-control" name="image_gallery[]" id="image_gallery" multiple accept="image/*">
                                    <small class="text-muted">Select multiple images for the product gallery</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Card: Publishing --}}
                    <div class="card custom-card section-card">
                        <div class="card-header"><i class="ri-upload-cloud-line me-2"></i>Publishing</div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" id="status">
                                    <option value="1">Published</option>
                                    <option value="0">Unpublished</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="product_tag">Product Tag / Badge</label>
                                <select class="form-select select2" name="product_tag[]" id="product_tag" multiple data-tags="true">
                                    <option value="New Arrival">New Arrival</option>
                                    <option value="Best Selling">Best Selling</option>
                                    <option value="Trending">Trending</option>
                                    <option value="Hot Deal">Hot Deal</option>
                                    <option value="Featured">Featured</option>
                                    <option value="Special Offer">Special Offer</option>
                                </select>
                                <small class="text-muted">Choose predefined badges or type custom badges</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="position">Position / Sort Order</label>
                                <input type="number" class="form-control" name="position" id="position" placeholder="0" value="0">
                                <small class="text-muted">Higher number = displayed first</small>
                            </div>
                        </div>
                    </div>

                </div>{{-- /RIGHT --}}

            </div>{{-- /row --}}

            <div class="d-flex justify-content-end mt-2 mb-4">
                <button type="submit" class="btn btn-success px-5"><i class="ri-save-line me-1"></i>Save Product</button>
            </div>

        </form>
    </div>
</div>

<!-- Add Attribute Item Modal -->
<div class="modal fade" id="add_attribute_item_modal" tabindex="-1" aria-labelledby="addAttrItemLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addAttrItemLabel">Add Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="quick_add_item_form">
                    @csrf
                    <input type="hidden" name="attribute_id" id="quick_attribute_id">
                    <div class="mb-3">
                        <label for="quick_item_name" class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" id="quick_item_name" placeholder="e.g. Red, XL, 500g" required>
                        <span class="text-danger small" id="quick_item_error"></span>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="quick_save_btn">Save Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/bootstrap-select-1.13/js/bootstrap-select.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/summernote/summernote-lite.min.js')}}"></script>

    <script>
        const existingAttributeImages = {};

        $(document).ready(function() {
            $('.select2').select2({ placeholder: "Select an option", allowClear: true, tags: true });
            initAttributeSelect2();
        });

        function initAttributeSelect2() {
            $('.select2-attribute').each(function() {
                if (!$(this).data('select2')) {
                    $(this).select2({
                        placeholder: "Select attribute",
                        allowClear: true,
                        width: '100%'
                    });
                }
            });
        }
    </script>

    <script>
        flatpickr("#expire_date", { dateFormat: "d-m-Y" });

        let duplicateProductField = false;

        function checkProductDuplicate(generateSku) {
            const name = $('#name').val().trim();
            const sku = $('#sku').val().trim();
            if (!name && !sku) return;

            $.ajax({
                url: '{{route('admin.product.sku_check')}}',
                type: 'POST',
                data: { _token: "{{csrf_token()}}", name: name, sku: generateSku ? '' : sku },
                success: function (data) {
                    if (generateSku && data.generated_sku) {
                        $('#sku').val(data.generated_sku);
                        if (typeof update_sku === 'function') {
                            update_sku();
                        }
                    }
                    $('#name').toggleClass('sku-duplicate', data.name_exists);
                    $('#sku').toggleClass('sku-duplicate', data.sku_exists);
                    $('#name_error_msg').text(data.name_exists ? 'Product name already exists!' : '');
                    $('#error_msg').text(data.sku_exists ? 'SKU already exists!' : '');
                    duplicateProductField = data.name_exists || data.sku_exists;
                    $('#product-form button[type="submit"]').prop('disabled', duplicateProductField);
                }
            });
        }

        $('#name').on('input change', function () { checkProductDuplicate(true); });
        $('#sku').on('input change', function () { checkProductDuplicate(false); });

        $('.summernote').summernote({
            height: 200,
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

        function renderAttributeImages() {
            const $container = $('#attribute-images-container');
            const activeAttrIds = [];

            $('.attr-checkbox:checked').each(function() {
                const hasImage = $(this).data('has-image') == 1;
                if (!hasImage) return;

                const attrId = $(this).data('attr-id');
                const attrName = $(this).data('attr-name') || 'Attribute';
                const $select = $(`#attr_select_${attrId}`);

                // Extract selected items from option:selected or select2 data
                const selectedData = [];
                $select.find('option:selected').each(function() {
                    const id = $(this).val();
                    const text = $(this).data('name') || $(this).text().trim();
                    if (id) {
                        selectedData.push({ id: id, text: text });
                    }
                });

                if (selectedData.length === 0) {
                    const s2Data = $select.select2('data') || [];
                    s2Data.forEach(item => {
                        if (item && item.id) {
                            selectedData.push({ id: item.id, text: item.text || item.name || 'Item' });
                        }
                    });
                }

                if (selectedData.length === 0) {
                    // Remove card if no items selected
                    $container.find(`[data-attr-image-card="${attrId}"]`).remove();
                    return;
                }

                activeAttrIds.push(attrId);

                let $card = $container.find(`[data-attr-image-card="${attrId}"]`);
                if ($card.length === 0) {
                    $card = $(`
                        <div class="card custom-card border shadow-none mb-3" data-attr-image-card="${attrId}">
                            <div class="card-header py-2 bg-light-subtle">
                                <strong class="text-dark"><i class="ri-image-line me-1 text-primary"></i>${attrName} Images</strong>
                            </div>
                            <div class="card-body p-3">
                                <div class="d-flex flex-wrap gap-3 attr-boxes-wrapper"></div>
                            </div>
                        </div>
                    `);
                    $container.append($card);
                }

                const $wrapper = $card.find('.attr-boxes-wrapper');
                const activeItemIds = [];

                selectedData.forEach(item => {
                    const itemId = item.id;
                    const itemName = item.text || (item.name || 'Item');
                    activeItemIds.push(String(itemId));

                    let $box = $wrapper.find(`[data-item-box="${itemId}"]`);
                    if ($box.length === 0) {
                        const existingImg = typeof existingAttributeImages !== 'undefined' && existingAttributeImages[attrId] && existingAttributeImages[attrId][itemId] ? existingAttributeImages[attrId][itemId] : null;

                        $box = $(`
                            <div class="attr-img-box text-center" data-item-box="${itemId}" style="min-width: 150px; max-width: 180px;">
                                <div class="fw-semibold small mb-2 text-truncate" title="${itemName}">${itemName}</div>
                                <div class="attr-preview-container mb-2">
                                    ${existingImg ? `
                                        <div class="position-relative d-inline-block">
                                            <img src="${existingImg}" class="rounded border" style="width: 50px; height: 50px; object-fit: cover;">
                                            <label class="d-block text-danger small mt-1 cursor-pointer">
                                                <input type="checkbox" name="remove_attr_image[${attrId}][${itemId}]" value="1"> Remove
                                            </label>
                                        </div>
                                    ` : `
                                        <div class="preview-img-holder d-none position-relative d-inline-block">
                                            <img src="" class="rounded border preview-img" style="width: 50px; height: 50px; object-fit: cover;">
                                        </div>
                                    `}
                                </div>
                                <input type="file" name="attribute_images[${attrId}][${itemId}]" class="form-control form-control-sm attr-file-input" accept="image/*">
                            </div>
                        `);
                        $wrapper.append($box);
                    } else {
                        $box.find('.fw-semibold').text(itemName).attr('title', itemName);
                    }
                });

                $wrapper.find('.attr-img-box').each(function() {
                    const bItemId = String($(this).data('item-box'));
                    if (!activeItemIds.includes(bItemId)) {
                        $(this).remove();
                    }
                });
            });

            $container.find('[data-attr-image-card]').each(function() {
                const cAttrId = $(this).data('attr-image-card');
                if (!activeAttrIds.includes(cAttrId)) {
                    $(this).remove();
                }
            });
        }

        $(document).on('change', '.attr-file-input', function() {
            const file = this.files && this.files[0];
            const $box = $(this).closest('.attr-img-box');
            let $holder = $box.find('.preview-img-holder');
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    if ($holder.length === 0) {
                        $box.find('.attr-preview-container').html(`
                            <div class="preview-img-holder position-relative d-inline-block">
                                <img src="${evt.target.result}" class="rounded border preview-img" style="width: 50px; height: 50px; object-fit: cover;">
                            </div>
                        `);
                    } else {
                        $holder.removeClass('d-none').find('img').attr('src', evt.target.result);
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        function update_sku() {
            $('#v_prod_name').val($('#name').val());
            $('#m_sku').val($('#sku').val());
            if ($('#sale_price').val() > 0) {
                $('#v_price').val($('#sale_price').val());
            } else {
                $('#v_price').val($('#regular_price').val());
            }

            // Check if any attributes are selected
            let hasSelectedValues = false;
            $('.attr-checkbox:checked').each(function() {
                const attrId = $(this).data('attr-id');
                const val = $(`#attr_select_${attrId}`).val();
                if (val && val.length > 0) {
                    hasSelectedValues = true;
                }
            });

            if (!hasSelectedValues) {
                $('#attribute-table-put').empty();
                return;
            }

            $.ajax({
                headers: { 'X-CSRF-TOKEN': "{{csrf_token()}}" },
                type: "POST",
                url: `{{route('admin.product.ajax.get.combined.attributes')}}`,
                data: $("#product-attributes").find('select:not(:disabled), input:not(:disabled)').serialize() +
                      '&v_price=' + encodeURIComponent($('#sale_price').val() || $('#regular_price').val() || '') +
                      '&v_wholesale_price=' + encodeURIComponent($('#wholesale_price').val() || '') +
                      '&m_sku=' + encodeURIComponent($('#sku').val() || ''),
                success: function (data) {
                    if (data) {
                        $('#attribute-table-put').empty().html(data);
                    } else {
                        $('#attribute-table-put').empty();
                    }
                }
            });
        }

        $(document).ready(function () {
            // Checkbox toggle
            $(document).on('change', '.attr-checkbox', function () {
                const attrId = $(this).data('attr-id');
                const isChecked = $(this).is(':checked');
                const $select = $(`#attr_select_${attrId}`);
                const $card = $(`#attr_card_${attrId}`);

                if (isChecked) {
                    $select.prop('disabled', false);
                    $card.addClass('active');
                } else {
                    $select.val(null).trigger('change').prop('disabled', true);
                    $card.removeClass('active');
                }

                renderAttributeImages();
                update_sku();
            });

            // Attribute select change (handles standard change and Select2 events)
            $(document).on('change select2:select select2:unselect select2:clear', '.select2-attribute', function () {
                renderAttributeImages();
                update_sku();
            });

            $('#sku, #regular_price, #sale_price, #name').on('keyup input', function () {
                update_sku();
            });

            // Quick Add Attribute Item
            $(document).on('click', '.add-attr-item-btn', function (e) {
                e.preventDefault();
                const attrId = $(this).data('attribute-id');
                const attrName = $(this).data('attribute-name') || 'Attribute';

                $('#quick_attribute_id').val(attrId);
                $('#addAttrItemLabel').text(`Add Item for ${attrName}`);
                $('#quick_item_name').val('');
                $('#quick_item_error').text('');
                $('#add_attribute_item_modal').modal('show');
            });

            $('#quick_add_item_form').on('submit', function (e) {
                e.preventDefault();
                const attrId = $('#quick_attribute_id').val();
                const name = $('#quick_item_name').val().trim();
                if (!name) return;

                $.ajax({
                    url: "{{ route('attribute_item.store') }}",
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        attribute_id: attrId,
                        name: name
                    },
                    beforeSend: function () {
                        $('#quick_save_btn').prop('disabled', true).text('Saving...');
                    },
                    success: function (data) {
                        $('#quick_save_btn').prop('disabled', false).text('Save Item');
                        if (data && data.id) {
                            const $select = $(`#attr_select_${attrId}`);
                            const $check = $(`#attr_check_${attrId}`);

                            if (!$check.is(':checked')) {
                                $check.prop('checked', true).trigger('change');
                            }

                            const newOption = new Option(data.name, data.id, true, true);
                            $(newOption).attr('data-name', data.name);
                            $select.append(newOption).trigger('change');

                            $('#add_attribute_item_modal').modal('hide');
                            $('#quick_item_name').val('');

                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Item added successfully',
                                    showConfirmButton: false,
                                    timer: 1000
                                });
                            }
                        } else if (data && data.res_status === 0) {
                            $('#quick_item_error').text(data.error?.name?.[0] || 'Validation error');
                        }
                    },
                    error: function (xhr) {
                        $('#quick_save_btn').prop('disabled', false).text('Save Item');
                        $('#quick_item_error').text(xhr.responseJSON?.message || 'Failed to add item');
                    }
                });
            });
        });

    </script>
    @include('backEnd.product.partials.package_scripts')
@endsection

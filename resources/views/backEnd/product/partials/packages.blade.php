@php
    $packagesList = old('packages');
    if (is_null($packagesList)) {
        $packagesList = isset($product) && $product->get_package ? $product->get_package->toArray() : [];
    }
    $isPackageActive = isset($isPackageActive) ? (bool) $isPackageActive : false;
@endphp

<div id="product-packages-section" class="{{ $isPackageActive ? '' : 'd-none' }}">
    <div class="d-flex align-items-center justify-content-between mb-1">
        <div>
            <h6 class="mb-0 fw-semibold text-dark"><i class="ri-gift-line me-1 text-primary"></i>Product Packages</h6>
            <small class="text-muted">Package mode is active. Variants/Attributes are disabled while Package is active.</small>
        </div>
        <button type="button" class="btn btn-primary btn-sm" id="add-package-row-btn" {{ $isPackageActive ? '' : 'disabled' }}>
            <i class="ri-add-line me-1"></i>Add Package
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0" id="packages-table">
            <thead>
                <tr>
                    <th>Package Name <span class="text-danger">*</span></th>
                    <th>Discount Text</th>
                    <th width="16%">Regular Price</th>
                    <th width="16%">Sale Price <span class="text-danger">*</span></th>
                    <th width="14%">Stock Out</th>
                    <th width="7%" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody id="package-rows-body">
                @forelse($packagesList as $idx => $pkg)
                    <tr class="package-row">
                        <td>
                            @if(!empty($pkg['id']))
                                <input type="hidden" name="packages[{{ $idx }}][id]" value="{{ $pkg['id'] }}" {{ $isPackageActive ? '' : 'disabled' }}>
                            @endif
                            <input type="text" class="form-control form-control-sm"
                                   name="packages[{{ $idx }}][package_name]"
                                   value="{{ $pkg['package_name'] ?? '' }}"
                                   placeholder="e.g. Pack of 2"
                                   required {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm"
                                   name="packages[{{ $idx }}][discount_text]"
                                   value="{{ $pkg['discount_text'] ?? '' }}"
                                   placeholder="e.g. Save 10%"
                                   {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                   name="packages[{{ $idx }}][pkg_regular_price]"
                                   value="{{ isset($pkg['pkg_regular_price']) && $pkg['pkg_regular_price'] !== '' ? (float) $pkg['pkg_regular_price'] : '' }}"
                                   placeholder="0.00"
                                   {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                   name="packages[{{ $idx }}][pkg_sale_price]"
                                   value="{{ isset($pkg['pkg_sale_price']) ? (float) $pkg['pkg_sale_price'] : '' }}"
                                   placeholder="0.00"
                                   required {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="number" min="1" class="form-control form-control-sm"
                                   name="packages[{{ $idx }}][pkg_stock_out]"
                                   value="{{ $pkg['pkg_stock_out'] ?? 1 }}"
                                   placeholder="1"
                                   {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-sm remove-package-row-btn" title="Remove" {{ $isPackageActive ? '' : 'disabled' }}>
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr class="package-row">
                        <td>
                            <input type="text" class="form-control form-control-sm"
                                   name="packages[0][package_name]"
                                   placeholder="e.g. Pack of 2"
                                   required {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm"
                                   name="packages[0][discount_text]"
                                   placeholder="e.g. Save 10%"
                                   {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                   name="packages[0][pkg_regular_price]"
                                   placeholder="0.00"
                                   {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                   name="packages[0][pkg_sale_price]"
                                   placeholder="0.00"
                                   required {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td>
                            <input type="number" min="1" class="form-control form-control-sm"
                                   name="packages[0][pkg_stock_out]"
                                   value="1"
                                   placeholder="1"
                                   {{ $isPackageActive ? '' : 'disabled' }}>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-danger btn-sm remove-package-row-btn" title="Remove" {{ $isPackageActive ? '' : 'disabled' }}>
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

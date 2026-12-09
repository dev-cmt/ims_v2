@extends('backEnd.layouts.master')
@section('title') Products @endsection

@section('body')
<style>
    .product-hover-image { position: relative; width: 45px; height: 45px; }
    .product-hover-image img { position: absolute; inset: 0; width: 45px; height: 45px; object-fit: cover; border-radius: 4px; transition: opacity .2s ease; }
    .product-hover-image .hover-image { opacity: 0; }
    .product-hover-image:hover .hover-image { opacity: 1; }
    .product-hover-image:hover .primary-image { opacity: 0; }
    .free-shipping-toggle { width: 2.5rem; height: 1.25rem; cursor: pointer; }
</style>
<div class="card custom-card">
    <div class="card-header justify-content-between">
        <div class="card-title">Product List</div>
        <div class="d-flex align-items-center gap-1">

            <form id="filterBar" method="GET" action="" class="d-flex align-items-center gap-1">
                <div class="input-group input-group-sm" style="width:200px;">
                    <input type="text" name="query" id="query" class="form-control form-control-sm"
                           value="{{ request()->query('query') ?? '' }}"
                           placeholder="Search products..." autocomplete="off">
                    @if(request()->query('query'))
                        <a href="{{ request()->fullUrlWithoutQuery('query') }}"
                           class="btn btn-sm btn-outline-secondary" title="Clear">
                            <i class="ti ti-x"></i>
                        </a>
                    @endif
                </div>

                <select name="store_id" id="store_id" class="form-select form-select-sm"
                        style="width:150px;" onchange="this.form.submit()">
                    <option value="">All Stores</option>
                    @if(isset($stores))
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}" {{ request('store_id') == $st->id ? 'selected' : '' }}>
                                {{ $st->name }}
                            </option>
                        @endforeach
                    @endif
                </select>

                <select name="product_type" id="product_type" class="form-select form-select-sm"
                        style="width:130px;" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="0" {{ request('product_type') === '0' ? 'selected' : '' }}>Single</option>
                    <option value="1" {{ request('product_type') === '1' ? 'selected' : '' }}>Variant</option>
                    <option value="2" {{ request('product_type') === '2' ? 'selected' : '' }}>Group</option>
                    <option value="3" {{ request('product_type') === '3' ? 'selected' : '' }}>Package</option>
                </select>

                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="ti ti-search"></i>
                </button>
                @if(request()->filled('query') || request()->filled('store_id') || request()->filled('product_type'))
                    <a href="{{ route('product.index') }}" class="btn btn-sm btn-outline-danger" title="Reset Filters">
                        <i class="ti ti-refresh"></i>
                    </a>
                @endif
            </form>

            <a href="{{ route('product.create') }}" class="btn btn-sm btn-success-gradient text-nowrap">
                <i class="ti ti-plus"></i> Add Product
            </a>
        </div>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered text-nowrap align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th width="4%" class="text-center">SL</th>
                        <th width="5%">Image</th>
                        <th>Name &amp; SKU</th>
                        <th width="11%">Category</th>
                        <th width="13%">Price</th>
                        <th width="7%" class="text-center">Stock</th>
                        <th width="8%" class="text-center">Type</th>
                        <th width="9%" class="text-center">Free Shipping</th>
                        <th width="8%" class="text-center">Status</th>
                        <th width="9%">Created At</th>
                        <th width="7%" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php $i = $products->firstItem() ?? 1; @endphp

                    @forelse($products as $item)

                        @php
                            $hasChildren = ($item->children && $item->children->count() > 0);
                            $isVariant   = (bool) $item->has_variant;
                            $isPackage   = (bool) $item->has_package;
                            $isGroup     = $hasChildren;

                            $typeLabel = 'Single';
                            $typeBadge = 'bg-info';
                            if ($isGroup) {
                                $typeLabel = 'Group';
                                $typeBadge = 'bg-warning text-dark';
                            } elseif ($isVariant) {
                                $typeLabel = 'Variant';
                                $typeBadge = 'bg-primary';
                            } elseif ($isPackage) {
                                $typeLabel = 'Package';
                                $typeBadge = 'bg-success';
                            }
                        @endphp

                        {{-- Parent Row --}}
                        <tr>
                            <td class="text-center fw-bold text-muted">{{ $i++ }}</td>

                            <td>
                                <div class="product-hover-image">
                                    <img class="primary-image" src="{{ $item->image ? asset($item->image) : asset('backEnd/assets/images/no_image.png') }}">
                                    @if($item->hover_image)
                                        <img class="hover-image" src="{{ asset($item->hover_image) }}">
                                    @endif
                                </div>
                            </td>

                            <td class="text-wrap">
                                <div class="fw-semibold">{{ $item->name }}</div>

                                @php
                                    $itemStoreIds = is_array($item->store_ids) ? $item->store_ids : (json_decode($item->store_ids ?? '[]', true) ?? []);
                                @endphp
                                @if(!empty($itemStoreIds) && isset($stores))
                                    <div class="mt-1">
                                        @foreach($itemStoreIds as $sId)
                                            @php $stObj = $stores->firstWhere('id', (int)$sId); @endphp
                                            @if($stObj)
                                                <span class="badge bg-primary-transparent border me-1" style="font-size:10px;">{{ $stObj->name }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                @if($isVariant && $item->get_product_attributes->count() > 0)
                                    @foreach($item->get_product_attributes as $sku)
                                        <small class="d-block text-muted">
                                            <i class="ti ti-barcode"></i> {{ $sku->variant_sku }}
                                            <b class="text-dark">({{ $sku->purchase_stock }})</b>
                                        </small>
                                    @endforeach
                                    @if($item->get_product_attributes->count() > 1)
                                        <small class="d-block text-success fw-bold">
                                            Total: {{ $item->get_product_attributes->sum('purchase_stock') }}
                                        </small>
                                    @endif
                                @else
                                    <small class="text-muted">
                                        <i class="ti ti-barcode"></i> {{ $item->sku ?? '—' }}
                                    </small>
                                @endif

                                @if($isGroup)
                                    <div class="mt-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-warning toggle-children"
                                                data-id="{{ $item->id }}"
                                                data-count="{{ $item->children->count() }}">
                                            <i class="ti ti-chevron-down"></i>
                                            Show Children ({{ $item->children->count() }})
                                        </button>
                                    </div>
                                @endif
                            </td>

                            <td>
                                @php $cats = $item->categories_list; @endphp
                                @if($cats && $cats->count() > 0)
                                    @foreach($cats as $c)
                                        <span class="badge bg-secondary-transparent">{{ $c->name }}</span>
                                    @endforeach
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>

                            <td>
                                <small class="d-block">
                                    <span class="text-muted">Purchase:</span>
                                    <b>{{ $settings->currency_sign }}{{ number_format($item->product_cost, 2, '.', '') }}</b>
                                </small>
                                <small class="d-block">
                                    <span class="text-muted">Sell:</span>
                                    @if($item->sale_price > 0)
                                        <b>{{ $settings->currency_sign }}{{ number_format($item->sale_price, 2, '.', '') }}</b>
                                        <span class="text-muted text-decoration-line-through">
                                            {{ $settings->currency_sign }}{{ number_format($item->regular_price, 2, '.', '') }}
                                        </span>
                                    @else
                                        <b>{{ $settings->currency_sign }}{{ number_format($item->regular_price, 2, '.', '') }}</b>
                                    @endif
                                </small>
                            </td>

                            <td class="text-center fw-bold">
                                @if($isGroup)
                                    @php
                                        $parentStock = $item->has_variant
                                            ? (int) $item->get_product_attributes->sum('purchase_stock')
                                            : (int) $item->purchase_items_sum_quantity;

                                        $childrenStock = $item->children->reduce(function($carry, $child) {
                                            if ($child->has_variant && $child->get_product_attributes->count()) {
                                                return $carry + (int) $child->get_product_attributes->sum('purchase_stock');
                                            }
                                            return $carry + (int) $child->purchaseItems->sum('quantity');
                                        }, 0);

                                        $groupStock = $parentStock + $childrenStock;
                                    @endphp
                                    <span class="text-warning">{{ $groupStock }}</span>
                                @elseif($isVariant)
                                    <span class="text-primary">{{ $item->get_product_attributes->sum('purchase_stock') }}</span>
                                @else
                                    @php $singleStock = (int) $item->purchase_items_sum_quantity; @endphp
                                    <span class="{{ $singleStock > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $singleStock }}
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <span class="badge {{ $typeBadge }}">{{ $typeLabel }}</span>
                                @if($isGroup)
                                    <small class="d-block text-muted">{{ $item->children->count() }} items</small>
                                @elseif($isPackage && $item->get_package)
                                    <small class="d-block text-muted">{{ $item->get_package->count() }} pkgs</small>
                                @endif
                            </td>

                            <td class="text-center">
                                <input type="checkbox" class="form-check-input free-shipping-toggle"
                                       data-url="{{ route('product.free_shipping.toggle', $item->id) }}"
                                       {{ $item->free_shipping ? 'checked' : '' }}
                                       aria-label="Toggle free shipping for {{ $item->name }}">
                            </td>

                            <td class="text-center">
                                @if($item->status == 1)
                                    <span class="badge bg-success">Published</span>
                                @else
                                    <span class="badge bg-danger">Unpublished</span>
                                @endif
                            </td>

                            <td>
                                <small>
                                    {{ date('d M, Y', strtotime($item->created_at)) }}<br>
                                    {{ date('h:i A', strtotime($item->created_at)) }}
                                </small>
                            </td>

                            <td class="text-center">
                                <a href="{{ route('product.edit', array_merge(['id' => $item->id], request()->query())) }}"
                                   class="btn btn-outline-secondary btn-sm mb-1" title="Edit">
                                    <i class="ti ti-edit"></i>
                                </a>
                                <br>
                                <a href="{{ route('product.delete', $item->id) }}"
                                   onclick="return confirm('Are You Sure?')"
                                   class="btn btn-outline-danger btn-sm" title="Delete">
                                    <i class="ti ti-trash"></i>
                                </a>
                            </td>
                        </tr>

                        {{-- Child Rows (hidden, toggled by button) --}}
                        @if($isGroup)
                            @foreach($item->children as $child)
                                <tr class="child-of-{{ $item->id }} table-warning" style="display:none;">
                                    <td class="text-center text-muted">
                                        <i class="ti ti-corner-down-right"></i>
                                    </td>

                                    <td>
                                        <img src="{{ $child->image ? asset($child->image) : asset('backEnd/assets/images/no_image.png') }}"
                                             style="width:38px;height:38px;object-fit:cover;border-radius:4px;">
                                    </td>

                                    <td class="text-wrap">
                                        <div class="fw-semibold">{{ $child->name }}</div>
                                        @php
                                            $childStoreIds = is_array($child->store_ids) ? $child->store_ids : (json_decode($child->store_ids ?? '[]', true) ?? []);
                                        @endphp
                                        @if(!empty($childStoreIds) && isset($stores))
                                            <div class="mt-1">
                                                @foreach($childStoreIds as $sId)
                                                    @php $stObj = $stores->firstWhere('id', (int)$sId); @endphp
                                                    @if($stObj)
                                                        <span class="badge bg-primary-transparent border me-1" style="font-size:10px;">{{ $stObj->name }}</span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                        @if($child->has_variant && $child->get_product_attributes->count())
                                            @foreach($child->get_product_attributes as $attr)
                                                <small class="d-block text-muted">
                                                    <i class="ti ti-barcode"></i> {{ $attr->variant_sku }}
                                                    <b class="text-dark">({{ $attr->purchase_stock }})</b>
                                                </small>
                                            @endforeach
                                            @if($child->get_product_attributes->count() > 1)
                                                <small class="d-block text-success fw-bold">
                                                    Total: {{ $child->get_product_attributes->sum('purchase_stock') }}
                                                </small>
                                            @endif
                                        @else
                                            <small class="text-muted">
                                                <i class="ti ti-barcode"></i> {{ $child->sku ?? '—' }}
                                            </small>
                                        @endif
                                    </td>

                                    <td>
                                        @php $childCats = $child->categories_list; @endphp
                                        @if($childCats && $childCats->count() > 0)
                                            @foreach($childCats as $cc)
                                                <span class="badge bg-secondary-transparent">{{ $cc->name }}</span>
                                            @endforeach
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>

                                    <td>
                                        <small class="d-block">
                                            <span class="text-muted">Purchase:</span>
                                            <b>{{ $settings->currency_sign }}{{ number_format($child->product_cost, 2, '.', '') }}</b>
                                        </small>
                                        <small class="d-block">
                                            <span class="text-muted">Sell:</span>
                                            @if($child->sale_price > 0)
                                                <b>{{ $settings->currency_sign }}{{ number_format($child->sale_price, 2, '.', '') }}</b>
                                                <span class="text-muted text-decoration-line-through">
                                                    {{ $settings->currency_sign }}{{ number_format($child->regular_price, 2, '.', '') }}
                                                </span>
                                            @else
                                                <b>{{ $settings->currency_sign }}{{ number_format($child->regular_price, 2, '.', '') }}</b>
                                            @endif
                                        </small>
                                    </td>

                                    <td class="text-center fw-bold">
                                        @if($child->has_variant && $child->get_product_attributes->count())
                                            <span class="text-primary">{{ $child->get_product_attributes->sum('purchase_stock') }}</span>
                                        @else
                                            @php $childStock = (int) $child->purchaseItems->sum('quantity'); @endphp
                                            <span class="{{ $childStock > 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $childStock }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        @if($child->has_variant)
                                            <span class="badge bg-primary">Variant</span>
                                        @else
                                            <span class="badge bg-info">Single</span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input free-shipping-toggle"
                                               data-url="{{ route('product.free_shipping.toggle', $child->id) }}"
                                               {{ $child->free_shipping ? 'checked' : '' }}
                                               aria-label="Toggle free shipping for {{ $child->name }}">
                                    </td>

                                    <td class="text-center">
                                        @if($child->status == 1)
                                            <span class="badge bg-success">Published</span>
                                        @else
                                            <span class="badge bg-danger">Unpublished</span>
                                        @endif
                                    </td>

                                    <td>
                                        <small>
                                            {{ date('d M, Y', strtotime($child->created_at)) }}<br>
                                            {{ date('h:i A', strtotime($child->created_at)) }}
                                        </small>
                                    </td>

                                    <td class="text-center">
                                        <a href="{{ route('product.edit', array_merge(['id' => $child->id], request()->query())) }}"
                                           class="btn btn-outline-secondary btn-sm mb-1" title="Edit">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <br>
                                        <a href="{{ route('product.delete', $child->id) }}"
                                           onclick="return confirm('Delete this item?')"
                                           class="btn btn-outline-danger btn-sm" title="Delete">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @endif

                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted fw-bold">
                                <i class="ti ti-inbox fs-1 d-block mb-1"></i>
                                No Products Found!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $products->links('backEnd.includes.paginate') }}
    </div>
</div>
@endsection

@section('js')
<script>
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.toggle-children');
        if (!btn) return;

        var id    = btn.getAttribute('data-id');
        var count = btn.getAttribute('data-count');
        var rows  = document.querySelectorAll('.child-of-' + id);
        var open  = btn.getAttribute('data-open') === '1';

        rows.forEach(function(row) {
            row.style.display = open ? 'none' : 'table-row';
        });

        if (open) {
            btn.setAttribute('data-open', '0');
            btn.classList.remove('btn-warning');
            btn.classList.add('btn-outline-warning');
            btn.innerHTML = '<i class="ti ti-chevron-down"></i> Show Children (' + count + ')';
        } else {
            btn.setAttribute('data-open', '1');
            btn.classList.remove('btn-outline-warning');
            btn.classList.add('btn-warning');
            btn.innerHTML = '<i class="ti ti-chevron-up"></i> Hide Children (' + count + ')';
        }
    });

    var queryInput = document.getElementById('query');
    if (queryInput) {
        var lastVal = queryInput.value;
        queryInput.addEventListener('blur', function () {
            if (this.value !== lastVal) document.getElementById('filterBar').submit();
        });
        queryInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); document.getElementById('filterBar').submit(); }
        });
    }

    document.addEventListener('change', function (e) {
        var toggle = e.target.closest('.free-shipping-toggle');
        if (!toggle) return;

        var checked = toggle.checked;
        toggle.disabled = true;
        fetch(toggle.dataset.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ free_shipping: checked ? 1 : 0 })
        }).then(function (response) {
            if (!response.ok) throw new Error('Unable to update free shipping');
            return response.json();
        }).then(function (data) {
            toggle.checked = data.free_shipping;
        }).catch(function () {
            toggle.checked = !checked;
            alert('Free shipping update failed.');
        }).finally(function () {
            toggle.disabled = false;
        });
    });
</script>
@endsection

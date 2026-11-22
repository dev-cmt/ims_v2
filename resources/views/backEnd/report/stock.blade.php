@extends('backEnd.layouts.master')
@section('title', 'Stock Report')

@section('css')
    <link href="{{ asset('backEnd/assets/libs/select2/select2.min.css') }}" rel="stylesheet"/>
    <style>
        .metric-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            transition: all 0.2s ease;
        }
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.05);
        }
        .metric-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
        }
        .filter-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1rem 1.25rem;
        }
        .nav-tabs-custom {
            border-bottom: 2px solid #e2e8f0;
            gap: 1rem;
        }
        .nav-tabs-custom .nav-link {
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 0.75rem 0.5rem;
            position: relative;
            transition: all 0.2s ease;
        }
        .nav-tabs-custom .nav-link.active {
            color: #3b82f6;
            font-weight: 700;
        }
        .nav-tabs-custom .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2px;
            background: #3b82f6;
            border-radius: 2px;
        }
        .table-stock thead th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .table-stock tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }
        .variant-table {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            width: 100%;
            max-width: 480px;
        }
        .variant-table thead th {
            background-color: #eef2f6 !important;
            color: #475569 !important;
            font-size: 0.74rem !important;
            font-weight: 700 !important;
            padding: 5px 10px !important;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        .variant-table tbody td {
            padding: 5px 10px !important;
            font-size: 0.78rem !important;
            border-bottom: 1px solid #f1f5f9 !important;
            vertical-align: middle !important;
        }
        .variant-table tbody tr:last-child td {
            border-bottom: none !important;
        }
        .badge-sku {
            background: #eef2ff;
            color: #4f46e5;
            border: 1px solid #e0e7ff;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
        }
        .badge-variants-count {
            background: #e0f2fe;
            color: #0284c7;
            border: 1px solid #bae6fd;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
        }
        .badge-stock-out {
            background-color: #ef4444;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0.4rem 0.9rem;
            border-radius: 6px;
            display: inline-block;
            box-shadow: 0 1px 2px rgba(239, 68, 68, 0.2);
        }
        .badge-stock-low {
            background-color: #f59e0b;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0.4rem 0.9rem;
            border-radius: 6px;
            display: inline-block;
            box-shadow: 0 1px 2px rgba(245, 158, 11, 0.2);
        }
        .badge-stock-in {
            background-color: #10b981;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0.4rem 0.9rem;
            border-radius: 6px;
            display: inline-block;
            box-shadow: 0 1px 2px rgba(16, 185, 129, 0.2);
        }
        .badge-purchases {
            background-color: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            display: inline-block;
            min-width: 42px;
        }
        .badge-sales {
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            display: inline-block;
            min-width: 42px;
        }
        .badge-cust-returns {
            background-color: #ecfeff;
            color: #0891b2;
            border: 1px solid #a5f3fc;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            display: inline-block;
            min-width: 42px;
        }
        .badge-supp-returns, .badge-adjustments {
            background-color: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            display: inline-block;
            min-width: 42px;
        }
        .badge-stock-level {
            background-color: #10b981;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.82rem;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            display: inline-block;
            min-width: 42px;
        }
    </style>
@endsection

@php
    $currency_sign = $data['settings']->currency_sign ?? '৳';
@endphp

@section('body')

    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between mt-4 mb-3 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0">Stock Report</h1>
        <div class="ms-md-1 ms-0">
            <nav>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="javascript:void(0);">Reports</a></li>
                    <li class="breadcrumb-item active">Stock Report</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- Top Summary Metrics Cards --}}
    <div class="row g-3 mb-4">
        {{-- Card 1: TOTAL PRODUCTS --}}
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="metric-card d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.04em;">PURCHASED PRODUCTS</span>
                    <h3 class="fw-bold text-primary mb-0 mt-1" style="font-size: 1.6rem;">{{ $data['totalProducts'] }}</h3>
                    <span class="text-muted" style="font-size: 0.75rem;">Items in Purchase Records</span>
                </div>
                <div class="metric-icon-box bg-primary-transparent text-primary">
                    <i class="ri-boxing-line"></i>
                </div>
            </div>
        </div>

        {{-- Card 2: TOTAL STOCK QTY --}}
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="metric-card d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.04em;">AVAILABLE STOCK QTY</span>
                    <h3 class="fw-bold text-success mb-0 mt-1" style="font-size: 1.6rem;">{{ $data['totalStockQty'] }}</h3>
                    <span class="text-muted" style="font-size: 0.75rem;">Units In Inventory</span>
                </div>
                <div class="metric-icon-box bg-success-transparent text-success">
                    <i class="ri-stack-line"></i>
                </div>
            </div>
        </div>

        {{-- Card 3: TOTAL PURCHASE VALUE --}}
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="metric-card d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.04em;">TOTAL PURCHASE VALUE</span>
                    <h3 class="fw-bold text-info mb-0 mt-1" style="font-size: 1.45rem;">{{ $currency_sign }}{{ number_format($data['totalPurchaseCost'], 2) }}</h3>
                    <span class="text-muted" style="font-size: 0.75rem;">Total Cost Investment</span>
                </div>
                <div class="metric-icon-box bg-info-transparent text-info">
                    <i class="ri-file-paper-2-line"></i>
                </div>
            </div>
        </div>

        {{-- Card 4: TOTAL SALE VALUE --}}
        <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
            <div class="metric-card d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.04em;">TOTAL SALE VALUE</span>
                    <h3 class="fw-bold text-success mb-0 mt-1" style="font-size: 1.45rem; color: #10b981 !important;">{{ $currency_sign }}{{ number_format($data['totalSaleValue'], 2) }}</h3>
                    <span class="text-muted" style="font-size: 0.75rem;">Expected Revenue</span>
                </div>
                <div class="metric-icon-box bg-warning-transparent text-warning">
                    <i class="ri-shopping-cart-2-line"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="card custom-card mb-4">
        <div class="card-body filter-card">
            <form action="{{ route('report.stocks') }}" method="GET">
                <div class="row g-2 align-items-center">
                    {{-- Product Filter --}}
                    <div class="col-xl-3 col-lg-3 col-md-6">
                        <label class="form-label text-muted small fw-semibold mb-1">Product</label>
                        <select name="product_id" class="form-select form-select-sm select2">
                            <option value="">-- All Purchased Products --</option>
                            @foreach($data['products'] as $id => $name)
                                <option value="{{ $id }}" {{ request('product_id') == $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Product Type / Category Filter --}}
                    <div class="col-xl-3 col-lg-3 col-md-6">
                        <label class="form-label text-muted small fw-semibold mb-1">Category</label>
                        <select name="category_id" class="form-select form-select-sm select2">
                            <option value="">All Categories</option>
                            @foreach($data['categories'] as $cat)
                                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Stock Status Filter --}}
                    <div class="col-xl-2 col-lg-2 col-md-4">
                        <label class="form-label text-muted small fw-semibold mb-1">Stock Status</label>
                        <select name="stock_status" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="1" {{ request('stock_status') === '1' ? 'selected' : '' }}>In Stock</option>
                            <option value="0" {{ request('stock_status') === '0' ? 'selected' : '' }}>Out Stock</option>
                        </select>
                    </div>

                    {{-- Sort By Stock --}}
                    <div class="col-xl-2 col-lg-2 col-md-4">
                        <label class="form-label text-muted small fw-semibold mb-1">Sort By Stock</label>
                        <select name="sort_stock" class="form-select form-select-sm">
                            <option value="default" {{ request('sort_stock') === 'default' || !request()->has('sort_stock') ? 'selected' : '' }}>Default</option>
                            <option value="high_to_low" {{ request('sort_stock') === 'high_to_low' ? 'selected' : '' }}>Highest Stock</option>
                            <option value="low_to_high" {{ request('sort_stock') === 'low_to_high' ? 'selected' : '' }}>Lowest Stock</option>
                        </select>
                    </div>

                    {{-- Buttons --}}
                    <div class="col-xl-2 col-lg-2 col-md-4 d-flex align-items-end gap-2 mt-md-4">
                        <button type="submit" class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                            <i class="ri-search-line"></i> Filter
                        </button>
                        <a href="{{ route('report.stocks') }}" class="btn btn-sm btn-light border text-muted w-100 d-inline-flex align-items-center justify-content-center gap-1" title="Reset Filters">
                            <i class="ri-refresh-line"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Main Content Card with Navigation Tabs --}}
    <div class="card custom-card">
        <div class="card-header border-bottom-0 pb-0">
            <ul class="nav nav-tabs nav-tabs-custom" id="stockTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ request('tab') !== 'movement' ? 'active' : '' }}" id="inventory-tab" data-bs-toggle="tab" data-bs-target="#inventory-pane" type="button" role="tab" aria-controls="inventory-pane" aria-selected="true">
                        <i class="ri-archive-line me-1"></i> Stock List
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ request('tab') === 'movement' ? 'active' : '' }}" id="movement-tab" data-bs-toggle="tab" data-bs-target="#movement-pane" type="button" role="tab" aria-controls="movement-pane" aria-selected="false">
                        <i class="ri-exchange-box-line me-1"></i> Movement Summary
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-0">
            <div class="tab-content" id="stockTabsContent">
                {{-- TAB 1: STOCK LIST (MATCHING EXACT USER DESIGN) --}}
                <div class="tab-pane fade {{ request('tab') !== 'movement' ? 'show active' : '' }}" id="inventory-pane" role="tabpanel" aria-labelledby="inventory-tab">
                    <div class="table-responsive">
                        <table class="table table-stock align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px;">#</th>
                                    <th class="text-center" style="width: 70px;">Image</th>
                                    <th>Product Information</th>
                                    <th class="text-center" style="width: 170px;">Available Stock</th>
                                    <th class="text-end" style="width: 180px;">Purchase Cost Value</th>
                                    <th class="text-end" style="width: 180px;">Sale Price Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $sl = ($productsList->currentPage() - 1) * $productsList->perPage() + 1;
                                @endphp
                                @forelse ($productsList as $item)
                                    <tr>
                                        {{-- 1. Index # --}}
                                        <td class="text-center text-muted fw-medium fs-13">{{ $sl++ }}</td>

                                        {{-- 2. Image --}}
                                        <td class="text-center">
                                            @if($item->image)
                                                <img width="52" height="52" class="rounded border object-fit-cover shadow-sm" src="{{ asset($item->image) }}" alt="{{ $item->name }}">
                                            @else
                                                <div class="rounded border bg-light text-muted d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                                    <i class="ri-image-line fs-20 text-secondary"></i>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- 3. Product Information --}}
                                        <td>
                                            {{-- Product Title --}}
                                            <div class="fw-bold text-dark fs-13 mb-1">{{ $item->name }}</div>

                                            {{-- Badges: SKU & Variant Count --}}
                                            <div class="d-flex align-items-center flex-wrap gap-1 mb-2">
                                                <span class="badge-sku">
                                                    SKU: {{ $item->sku ?: ($item->product_code ?: 'N/A') }}
                                                </span>
                                                @if($item->has_variant == 1 && $item->get_product_attributes && $item->get_product_attributes->count() > 0)
                                                    <span class="badge-variants-count">
                                                        <i class="ri-git-branch-line me-1"></i>{{ $item->get_product_attributes->count() }} Variants
                                                    </span>
                                                @endif
                                            </div>

                                            {{-- Nested Sub-table for Variants --}}
                                            @if($item->has_variant == 1 && $item->get_product_attributes && $item->get_product_attributes->count() > 0)
                                                <div class="variant-table">
                                                    <table class="table mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Variant SKU</th>
                                                                <th class="text-center" style="width: 70px;">Stock</th>
                                                                <th class="text-end" style="width: 90px;">Cost/u</th>
                                                                <th class="text-end" style="width: 90px;">Sale/u</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($item->get_product_attributes as $attr)
                                                                <tr>
                                                                    <td class="fw-medium text-dark">
                                                                        {{ $attr->variant_sku ?: ($attr->variant_code ?: $attr->getAttributeNames()) }}
                                                                    </td>
                                                                    <td class="text-center">
                                                                        @if($attr->available_stock <= 0)
                                                                            <span class="text-danger fw-bold">0</span>
                                                                        @else
                                                                            <span class="text-success fw-bold">{{ $attr->available_stock }}</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-end text-muted">
                                                                        {{ $currency_sign }}{{ number_format($attr->variant_purchase_cost ?: ($item->product_cost ?: 0), 2) }}
                                                                    </td>
                                                                    <td class="text-end fw-bold" style="color: #2563eb;">
                                                                        {{ $currency_sign }}{{ number_format($attr->variant_price ?: (($item->sale_price ?: $item->regular_price) ?: 0), 2) }}
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- 4. Available Stock --}}
                                        <td class="text-center">
                                            @if($item->available_stock <= 0)
                                                <span class="badge-stock-out">Out of Stock (0)</span>
                                            @elseif($item->available_stock < ($item->alert_quantity ?: 5))
                                                <span class="badge-stock-low">Low Stock ({{ $item->available_stock }})</span>
                                            @else
                                                <span class="badge-stock-in">In Stock ({{ $item->available_stock }})</span>
                                            @endif
                                        </td>

                                        {{-- 5. Purchase Cost Value --}}
                                        <td class="text-end">
                                            @if($item->has_variant == 1 && $item->get_product_attributes && $item->get_product_attributes->count() > 0)
                                                @php
                                                    $pTotal = $item->get_product_attributes->sum(fn($a) => ($a->variant_purchase_cost ?: ($item->product_cost ?: 0)) * $a->available_stock);
                                                @endphp
                                                <div class="fw-bold fs-14 text-dark">{{ $currency_sign }}{{ number_format($pTotal, 2) }}</div>
                                                <div class="text-muted small" style="font-size: 0.72rem;">Variant Total</div>
                                            @else
                                                <div class="fw-bold fs-14 text-dark">{{ $currency_sign }}{{ number_format(($item->product_cost ?: 0) * $item->available_stock, 2) }}</div>
                                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $currency_sign }}{{ number_format($item->product_cost ?: 0, 2) }}/unit</div>
                                            @endif
                                        </td>

                                        {{-- 6. Sale Price Value --}}
                                        <td class="text-end">
                                            @if($item->has_variant == 1 && $item->get_product_attributes && $item->get_product_attributes->count() > 0)
                                                @php
                                                    $sTotal = $item->get_product_attributes->sum(fn($a) => ($a->variant_price ?: (($item->sale_price ?: $item->regular_price) ?: 0)) * $a->available_stock);
                                                @endphp
                                                <div class="fw-bold fs-14" style="color: #10b981;">{{ $currency_sign }}{{ number_format($sTotal, 2) }}</div>
                                                <div class="text-muted small" style="font-size: 0.72rem;">Variant Total</div>
                                            @else
                                                @php
                                                    $unitSale = ($item->sale_price ?: $item->regular_price) ?: 0;
                                                @endphp
                                                <div class="fw-bold fs-14" style="color: #10b981;">{{ $currency_sign }}{{ number_format($unitSale * $item->available_stock, 2) }}</div>
                                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $currency_sign }}{{ number_format($unitSale, 2) }}/unit</div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="ri-inbox-line fs-36 text-secondary d-block mb-2"></i>
                                            <span class="fs-14">No purchased product stock records found.</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 2: STOCK MOVEMENT SUMMARY --}}
                <div class="tab-pane fade {{ request('tab') === 'movement' ? 'show active' : '' }}" id="movement-pane" role="tabpanel" aria-labelledby="movement-tab">
                    <div class="table-responsive">
                        <table class="table table-stock align-middle text-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px;">#</th>
                                    <th style="min-width: 240px;">Product Name</th>
                                    <th class="text-center" style="min-width: 110px;">Purchases</th>
                                    <th class="text-center" style="min-width: 110px;">Sales</th>
                                    <th class="text-center" style="min-width: 130px;">Customer Returns</th>
                                    <th class="text-center" style="min-width: 130px;">Supplier Returns</th>
                                    <th class="text-center" style="min-width: 120px;">Adjustments</th>
                                    <th class="text-center" style="min-width: 120px;">Stock Level</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $slMov = ($productsList->currentPage() - 1) * $productsList->perPage() + 1;
                                @endphp
                                @forelse ($productsList as $item)
                                    @php
                                        $m = $data['movements']->get($item->id);
                                        $purchases       = (int) ($m->purchases ?? 0);
                                        $sales           = (int) ($m->sales ?? 0);
                                        $customerReturns = (int) ($m->customer_returns ?? 0);
                                        $supplierReturns = (int) ($m->supplier_returns ?? 0);
                                        $adjustments     = (int) ($m->adjustments ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="text-center fw-medium text-muted">{{ $slMov++ }}</td>
                                        <td>
                                            <div class="fw-bold text-dark fs-13">{{ $item->name }}</div>
                                            @if($item->sku || $item->product_code)
                                                <div class="text-muted small">#{{ $item->product_code ?: $item->sku }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-purchases">+{{ $purchases }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-sales">-{{ $sales }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-cust-returns">+{{ $customerReturns }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-supp-returns">{{ $supplierReturns }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-adjustments">{{ $adjustments > 0 ? '+'.$adjustments : $adjustments }}</span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge-stock-level">{{ $item->available_stock }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="ri-inbox-line fs-36 text-secondary d-block mb-2"></i>
                                            <span class="fs-14">No stock movement records found.</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Footer Pagination & Counter --}}
            @if($productsList->hasPages() || $productsList->total() > 0)
                <div class="w-100 px-3 py-2">
                    {{ $productsList->links('backEnd.includes.paginate') }}
                </div>
            @endif
        </div>
    </div>

@endsection

@section('js')
    <script src="{{ asset('backEnd/assets/libs/select2/select2.min.js') }}"></script>
    <script>
        $(document).ready(function() {
            if ($.fn.select2) {
                $('.select2').select2({
                    width: '100%',
                    allowClear: true
                });
            }

            // Sync active tab with URL query parameter when clicked
            $('#stockTabs button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
                const target = $(e.target).attr('id');
                const url = new URL(window.location.href);
                if (target === 'movement-tab') {
                    url.searchParams.set('tab', 'movement');
                } else {
                    url.searchParams.delete('tab');
                }
                window.history.replaceState(null, '', url.toString());
            });
        });
    </script>
@endsection

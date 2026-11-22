@extends('backEnd.layouts.master')
@section('title', 'Purchase Receive Management')

@section('css')
    <style>
        .table-receive-management thead th {
            background: #f1f5f9;
            color: #475569;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .table-receive-management tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.875rem;
        }
        .table-receive-management tbody tr:hover {
            background-color: #f8fafc;
        }
        .items-inner-table {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 0;
            font-size: 0.82rem;
            min-width: 320px;
        }
        .items-inner-table thead th {
            background: #f1f5f9 !important;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.45rem 0.65rem !important;
            border-bottom: 1px solid #e2e8f0 !important;
            text-transform: capitalize;
        }
        .items-inner-table tbody td {
            padding: 0.45rem 0.65rem !important;
            border-bottom: 1px solid #f1f5f9 !important;
            font-size: 0.82rem;
        }
        .items-inner-table tbody tr:last-child td {
            border-bottom: none !important;
        }
        .badge-status-received {
            background-color: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            border-radius: 20px;
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .badge-status-received:hover {
            background-color: #d1fae5;
            color: #047857;
        }
        .badge-status-ordered {
            background-color: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
            border-radius: 20px;
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .badge-status-ordered:hover {
            background-color: #dbeafe;
            color: #1d4ed8;
        }
        .badge-status-partial {
            background-color: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
            border-radius: 20px;
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .badge-status-partial:hover {
            background-color: #fef3c7;
            color: #b45309;
        }
        .filter-input {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.875rem;
            padding: 0.45rem 0.75rem;
        }
        .filter-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        }

        /* Modal Styles */
        .modal-custom-receive .modal-content {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .modal-custom-receive .modal-header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 1.5rem;
        }
        .modal-custom-receive .modal-body {
            padding: 1.5rem;
            background: #ffffff;
        }
        .rcv-header-summary {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .rcv-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.2rem;
        }
        .badge-rcv-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
        }
        .badge-rcv-fully {
            background: #10b981;
            color: #ffffff;
        }
        .badge-rcv-partial {
            background: #f59e0b;
            color: #ffffff;
        }
        .badge-rcv-pending {
            background: #3b82f6;
            color: #ffffff;
        }
        .rcv-alert-banner {
            border-radius: 8px;
            padding: 0.75rem 1rem;
        }
        .rcv-alert-complete {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }
        .rcv-alert-pending {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
        }
        .rcv-modal-table thead th {
            background: #f8fafc !important;
            color: #475569;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 0.75rem 0.85rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .rcv-modal-table tbody td {
            padding: 0.75rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .rcv-sku-pill {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #dbeafe;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.15rem 0.45rem;
            border-radius: 4px;
        }
        .rcv-progress-bar-line {
            height: 4px;
            border-radius: 2px;
            background: #e2e8f0;
            overflow: hidden;
            margin-top: 0.35rem;
        }
        .rcv-qty-badge-received {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            border-radius: 6px;
            padding: 0.25rem 0.65rem;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-block;
            min-width: 38px;
        }
        .badge-item-done {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            border-radius: 20px;
            padding: 0.3rem 0.7rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .btn-modal-indigo {
            background: #4f46e5;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        .btn-modal-indigo:hover {
            background: #4338ca;
            color: #ffffff;
            transform: translateY(-1px);
        }
        .btn-receive-action {
            background: #3b82f6;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.2s ease;
        }
        .btn-receive-action:hover {
            background: #2563eb;
            color: #ffffff;
            transform: translateY(-1px);
        }
        .qty-progress-card {
            min-width: 170px;
        }
        .qty-progress-bar {
            height: 6px;
            border-radius: 3px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .pill-stat-purch {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.15rem 0.45rem;
            border-radius: 4px;
        }
        .pill-stat-rcvd {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.15rem 0.45rem;
            border-radius: 4px;
        }
    </style>
@endsection

@section('body')
    @php
        $currency = $setting->currency_sign ?? '৳';
    @endphp

    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between mt-4 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0">Purchase Receive Management</h1>
        <div class="ms-md-1 ms-0">
            <nav>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('purchase.index') }}">Purchase</a></li>
                    <li class="breadcrumb-item active">Purchase Receive</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Purchase Receive Card -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card custom-card">
                {{-- Card Header with Title, Subtitle and Filter Toolbar --}}
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="card-title m-0">Purchase Receive Management</div>

                    <form action="{{ route('purchase.receive.index') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 m-0">
                        {{-- Search input --}}
                        <div class="input-group input-group-sm" style="width: auto; min-width: 220px; max-width: 280px;">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="ri-search-line"></i>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}"
                                class="form-control border-start-0"
                                placeholder="Search memo, product, supplier...">
                        </div>

                        {{-- Status Select --}}
                        <select name="status" class="form-select form-select-sm" style="width: auto; min-width: 130px;">
                            <option value="all" {{ request('status') === 'all' || !request()->has('status') ? 'selected' : '' }}>All Status</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Received</option>
                            <option value="2" {{ request('status') === '2' ? 'selected' : '' }}>Partially Received</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Ordered (Pending)</option>
                        </select>

                        {{-- Filter Button --}}
                        <button type="submit" class="btn btn-sm btn-primary-gradient px-3 fw-semibold d-inline-flex align-items-center gap-1 shadow-sm">
                            <i class="ri-filter-3-line"></i> Filter
                        </button>

                        {{-- Reset Button --}}
                        @if(request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
                            <a href="{{ route('purchase.receive.index') }}" class="btn btn-sm btn-light border text-muted px-2" title="Reset Filters">
                                <i class="ri-refresh-line"></i>
                            </a>
                        @endif
                    </form>
                </div>

                {{-- Table Body --}}
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-receive-management align-middle text-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px;">SL</th>
                                    <th style="min-width: 170px;">MEMO & DATE</th>
                                    <th style="min-width: 180px;">SUPPLIER</th>
                                    <th style="min-width: 320px;">PURCHASED ITEMS</th>
                                    <th style="min-width: 190px;">QUANTITY PROGRESS</th>
                                    <th class="text-center" style="min-width: 130px;">STATUS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($purchases as $item)
                                    @php
                                        $totalPurchQty = $item->purchase_items->sum('purchase_qty');
                                        $totalRcvdQty  = $item->purchase_items->sum('recived_qty');
                                        $totalStockQty = $item->purchase_items->sum('quantity');
                                        $pct = $totalPurchQty > 0 ? min(100, round(($totalRcvdQty / $totalPurchQty) * 100)) : 0;
                                        $allReceived = ($totalPurchQty > 0 && $totalRcvdQty >= $totalPurchQty) || $item->status == 1;
                                        $isPartial   = !$allReceived && ($totalRcvdQty > 0 || $item->status == 2);
                                    @endphp
                                    <tr id="purchase-row-{{ $item->id }}">
                                        {{-- SL --}}
                                        <td class="text-center fw-semibold text-muted">
                                            {{ $loop->iteration + ($purchases->currentPage() - 1) * $purchases->perPage() }}
                                        </td>

                                        {{-- MEMO & DATE --}}
                                        <td>
                                            <div class="d-flex align-items-center gap-2 text-muted fs-12 mb-1">
                                                <i class="ri-calendar-line text-secondary"></i>
                                                <span>{{ date('d M Y', strtotime($item->date)) }}</span>
                                            </div>
                                            <div class="fw-bold text-dark fs-13 font-monospace">
                                                {{ $item->memo_number ? (Str::startsWith($item->memo_number, '#') ? $item->memo_number : '#' . $item->memo_number) : '#PUR-' . str_pad($item->id, 5, '0', STR_PAD_LEFT) }}
                                            </div>
                                        </td>

                                        {{-- SUPPLIER --}}
                                        <td>
                                            <div class="fw-bold text-dark fs-14 mb-1">
                                                {{ $item->get_supplier->name ?? 'N/A' }}
                                            </div>
                                            @if(optional($item->get_supplier)->phone)
                                                <div class="d-flex align-items-center gap-1 text-muted fs-12">
                                                    <i class="ri-phone-line text-secondary"></i>
                                                    <span>{{ $item->get_supplier->phone }}</span>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- PURCHASED ITEMS --}}
                                        <td>
                                            <div class="items-inner-table-wrapper">
                                                <table class="table items-inner-table mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Product</th>
                                                            <th class="text-center" style="width: 50px;">Qty</th>
                                                            <th class="text-center" style="width: 50px;">Rcvd</th>
                                                            <th class="text-center" style="width: 50px;">Rem</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($item->purchase_items as $pItem)
                                                            @php
                                                                $itemRem = max(0, $pItem->purchase_qty - $pItem->recived_qty);
                                                                $itemSku = $pItem->sku ?: ($pItem->item_code ?: 'single');
                                                            @endphp
                                                            <tr>
                                                                <td>
                                                                    <div class="fw-bold text-dark" style="font-size: 0.8rem;">
                                                                        {{ Str::limit($pItem->get_product->name ?? 'Product', 26) }}
                                                                    </div>
                                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                                        #{{ $itemSku }}
                                                                    </div>
                                                                </td>
                                                                <td class="text-center fw-semibold text-dark">{{ $pItem->purchase_qty }}</td>
                                                                <td class="text-center fw-bold text-success">{{ $pItem->recived_qty }}</td>
                                                                <td class="text-center fw-semibold" style="color: {{ $itemRem > 0 ? '#ea580c' : '#94a3b8' }};">
                                                                    {{ $itemRem }}
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="4" class="text-center text-muted py-2" style="font-size: 0.75rem;">No items</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>

                                        {{-- QUANTITY PROGRESS --}}
                                        <td>
                                            <div class="qty-progress-card">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fw-bold text-dark fs-12">{{ $totalRcvdQty }} / {{ $totalPurchQty }} Pcs</span>
                                                    <span class="fw-bold fs-12 {{ $pct >= 100 ? 'text-success' : ($pct > 0 ? 'text-warning' : 'text-muted') }}">
                                                        {{ $pct }}%
                                                    </span>
                                                </div>
                                                <div class="progress qty-progress-bar mb-2">
                                                    <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : ($pct > 0 ? 'bg-warning' : 'bg-secondary') }}"
                                                         role="progressbar"
                                                         style="width: {{ $pct }}%;"
                                                         aria-valuenow="{{ $pct }}"
                                                         aria-valuemin="0"
                                                         aria-valuemax="100"></div>
                                                </div>
                                                <div class="d-flex align-items-center gap-1">
                                                    <span class="pill-stat-purch">Purch: {{ $totalPurchQty }}</span>
                                                    <span class="pill-stat-rcvd">Rcvd: {{ $totalRcvdQty }}</span>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- STATUS & ACTION --}}
                                        <td class="text-center">
                                            <div class="d-flex flex-column align-items-center gap-2">
                                                @if($allReceived)
                                                    <span class="badge-status-received view_btn" data-id="{{ $item->id }}" title="Click to view details">
                                                        <i class="ri-checkbox-circle-line"></i> Received
                                                    </span>
                                                @elseif($isPartial)
                                                    <span class="badge-status-partial view_btn" data-id="{{ $item->id }}" title="Click to receive stock">
                                                        <i class="ri-time-line"></i> Partial ({{ $totalRcvdQty }}/{{ $totalPurchQty }})
                                                    </span>
                                                    <button type="button" class="btn btn-receive-action view_btn btn-sm" data-id="{{ $item->id }}">
                                                        <i class="ri-inbox-archive-line"></i> Receive
                                                    </button>
                                                @else
                                                    <span class="badge-status-ordered view_btn" data-id="{{ $item->id }}" title="Click to receive stock">
                                                        <i class="ri-inbox-archive-line"></i> Ordered
                                                    </span>
                                                    <button type="button" class="btn btn-receive-action view_btn btn-sm" data-id="{{ $item->id }}">
                                                        <i class="ri-inbox-archive-line"></i> Receive
                                                    </button>
                                                @endif

                                                {{-- 2 New Buttons: List (Batches) & Sticker Print --}}
                                                <div class="d-flex align-items-center gap-1 mt-1">
                                                    <button type="button" class="btn btn-sm btn-outline-primary view_batches_btn px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center gap-1 shadow-sm" data-id="{{ $item->id }}" title="View Sticker Batches List">
                                                        <i class="ri-list-check-2"></i> List
                                                    </button>
                                                    <a href="{{ route('purchase.print.stickers', $item->id) }}" target="_blank" class="btn btn-sm btn-outline-warning px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center gap-1 text-dark shadow-sm" title="Print Sticker Labels">
                                                        <i class="ri-printer-line text-warning"></i> Sticker Print
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                                                <i class="ri-inbox-archive-line fs-36 text-secondary mb-2"></i>
                                                <h6 class="fw-semibold mb-1">No Purchase Records Found</h6>
                                                <p class="fs-12 text-muted mb-0">Try adjusting your search criteria or filter options.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if($purchases->hasPages())
                        <div class="p-3 border-top d-flex justify-content-end">
                            {{ $purchases->appends(request()->query())->links('backEnd.includes.paginate') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Receive Modal -->
    <div class="modal fade modal-custom-receive" id="view" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-bold text-dark fs-16 d-flex align-items-center gap-2" id="viewModalLabel">
                        <i class="ri-store-2-line text-primary"></i> Purchase Item(s) — Receive Stock
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4" id="purchase_item_view">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted fs-13">Loading purchase items...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Batch List Modal (PurchaseItemBatch) -->
    <div class="modal fade modal-custom-receive" id="batchModal" tabindex="-1" aria-labelledby="batchModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-bold text-dark fs-16 d-flex align-items-center gap-2" id="batchModalLabel">
                        <i class="ri-barcode-box-line text-primary"></i> Purchase Item Batches & Stickers
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4" id="purchase_batch_view">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted fs-13">Loading batches...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(function() {
            let activePurchaseId = null;

            // Open modal and load purchase items
            $(document).on('click', '.view_btn', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                activePurchaseId = id;
                $('#view').modal('show');
                $('#purchase_item_view').html(`
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted fs-13">Loading purchase items...</p>
                    </div>
                `);

                loadModalContent(id);
            });

            // Open batch list modal and load PurchaseItemBatches
            $(document).on('click', '.view_batches_btn', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                $('#batchModal').modal('show');
                $('#purchase_batch_view').html(`
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted fs-13">Loading sticker batches...</p>
                    </div>
                `);

                $.get("{{ route('get.purchase-batches') }}", {
                    _token: "{{ csrf_token() }}",
                    id: id
                }, function(data) {
                    $('#purchase_batch_view').html(data);
                }).fail(function() {
                    $('#purchase_batch_view').html(
                        '<div class="text-center py-4 text-danger"><i class="ri-error-warning-line fs-24 d-block mb-2"></i>Failed to load batches. Please try again.</div>'
                    );
                });
            });

            function loadModalContent(id) {
                $.get("{{ route('get.purchase-recive-items') }}", {
                    _token: "{{ csrf_token() }}",
                    id: id
                }, function(data) {
                    $('#purchase_item_view').html(data);
                }).fail(function() {
                    $('#purchase_item_view').html(
                        '<div class="text-center py-4 text-danger"><i class="ri-error-warning-line fs-24 d-block mb-2"></i>Failed to load purchase items. Please try again.</div>'
                    );
                });
            }

            // Real-time input validation on receiving quantity
            $(document).on('input', '.receive-input-field', function() {
                const val = parseInt($(this).val()) || 0;
                const max = parseInt($(this).data('max')) || 0;
                const id = $(this).data('id');
                const btn = $(`#btn-save-${id}`);

                if (val < 1 || val > max) {
                    $(this).addClass('is-invalid border-danger');
                    btn.prop('disabled', true);
                } else {
                    $(this).removeClass('is-invalid border-danger');
                    btn.prop('disabled', false);
                }
            });

            // Single Item Save AJAX
            $(document).on('click', '.save-receive-single', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const input = $(`#input-receive-${id}`);
                const val = parseInt(input.val()) || 0;
                const max = parseInt(input.data('max')) || 0;
                const btn = $(this);

                if (val < 1 || val > max) {
                    alert(`Please enter a valid quantity between 1 and ${max}`);
                    return;
                }

                btn.html('<span class="spinner-border spinner-border-sm" role="status"></span>').prop('disabled', true);

                $.post("{{ route('purchase.receive.ajax') }}", {
                    _token: "{{ csrf_token() }}",
                    item_id: id,
                    received: val
                }).done(function(res) {
                    if (res.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(res.message || 'Stock received successfully!');
                        }
                        // Reload modal content to reflect updated quantities & badges
                        if (activePurchaseId) {
                            loadModalContent(activePurchaseId);
                        }
                    } else {
                        alert(res.message || 'Error receiving stock.');
                        btn.html('<i class="ri-download-2-line"></i>').prop('disabled', false);
                    }
                }).fail(function(xhr) {
                    let msg = 'Server error occurred.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                    btn.html('<i class="ri-download-2-line"></i>').prop('disabled', false);
                });
            });

            // Receive All Remaining Items AJAX
            $(document).on('click', '#save-all', function(e) {
                e.preventDefault();
                const btn = $(this);
                const itemsToReceive = [];

                $('.receive-input-field').each(function() {
                    const id = $(this).data('id');
                    const max = parseInt($(this).data('max')) || 0;
                    const val = parseInt($(this).val()) || 0;
                    if (val > 0 && val <= max) {
                        itemsToReceive.push({ id: id, qty: val });
                    }
                });

                if (!itemsToReceive.length) {
                    alert('No remaining items to receive.');
                    return;
                }

                btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Processing...').prop('disabled', true);

                $.post("{{ route('purchase.receive.ajax') }}", {
                    _token: "{{ csrf_token() }}",
                    items: itemsToReceive.map(item => ({ item_id: item.id, received: item.qty }))
                }).done(function(res) {
                    if (res.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.success(res.message || 'All items received successfully!');
                        }
                        if (activePurchaseId) {
                            loadModalContent(activePurchaseId);
                        }
                    } else {
                        alert(res.message || 'Error receiving stock.');
                    }
                }).fail(function(xhr) {
                    let msg = 'Server error occurred.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    alert(msg);
                }).always(function() {
                    btn.html('<i class="ri-check-double-line me-1"></i> Receive All').prop('disabled', false);
                });
            });

            // When modal closes, refresh table row or reload if needed to keep index in sync
            $('#view').on('hidden.bs.modal', function() {
                // If any receive happened, reloading the page ensures background table statistics are fully synced
                if ($('.row-complete').length > 0) {
                    location.reload();
                }
            });
        });
    </script>
@endsection

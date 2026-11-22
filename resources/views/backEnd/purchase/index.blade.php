@extends('backEnd.layouts.master')
@section('title', 'Purchase Management')

@section('css')
    <style>
        .table-purchase-management thead th {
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
        .table-purchase-management tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.875rem;
        }
        .table-purchase-management tbody tr:hover {
            background-color: #f8fafc;
        }
        .items-inner-table {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 0;
            font-size: 0.82rem;
            min-width: 280px;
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
        }
        .payment-mode-badge {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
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
    </style>
@endsection

@section('body')
    @php
        $currency = $setting->currency_sign ?? '৳';
    @endphp

    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between mt-4 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0">Purchase Management</h1>
        <div class="ms-md-1 ms-0">
            <nav>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Purchase</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Purchase List Card -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card custom-card">
                {{-- Card Header with Filter Toolbar --}}
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="card-title m-0">Purchase Management</div>

                    <form action="{{ route('purchase.index') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 m-0">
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
                        <select name="status" class="form-select form-select-sm" style="width: auto; min-width: 120px;">
                            <option value="all" {{ request('status') === 'all' || !request()->has('status') ? 'selected' : '' }}>All Status</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Ordered</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Received</option>
                            <option value="2" {{ request('status') === '2' ? 'selected' : '' }}>Partial Receive</option>
                        </select>

                        {{-- Filter Button --}}
                        <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 px-3">
                            <i class="ri-filter-3-line"></i> Filter
                        </button>

                        {{-- Reset Button --}}
                        @if(request()->filled('search') || (request()->filled('status') && request('status') !== 'all'))
                            <a href="{{ route('purchase.index') }}" class="btn btn-sm btn-light border text-muted" title="Reset Filters">
                                <i class="ri-refresh-line"></i>
                            </a>
                        @endif

                        {{-- Add Purchase Button --}}
                        <a href="{{ route('purchase.create') }}" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1">
                            <i class="ri-add-line"></i> Add Purchase
                        </a>
                    </form>
                </div>

                {{-- Card Body / Table --}}
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-purchase-management mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px;">SL</th>
                                    <th style="min-width: 170px;">MEMO & DATE</th>
                                    <th style="min-width: 170px;">SUPPLIER</th>
                                    <th style="min-width: 320px;">PURCHASED ITEMS</th>
                                    <th style="min-width: 160px;">AMOUNT DETAILS</th>
                                    <th class="text-center" style="width: 130px;">STATUS</th>
                                    <th class="text-end" style="width: 100px;">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php($i = ($purchases->currentPage() - 1) * $purchases->perPage() + 1)
                                @forelse ($purchases as $item)
                                    <tr>
                                        {{-- SL --}}
                                        <td class="text-center fw-medium text-muted">{{ $i++ }}</td>

                                        {{-- MEMO & DATE --}}
                                        <td>
                                            <div class="d-flex align-items-center gap-1 text-muted small mb-1">
                                                <i class="ri-calendar-line text-primary"></i>
                                                <span>{{ date('d M Y', strtotime($item->date)) }}</span>
                                            </div>
                                            <div class="fw-bold text-dark fs-13">
                                                {{ $item->memo_number ? (Str::startsWith($item->memo_number, '#') ? $item->memo_number : '#' . $item->memo_number) : '#PUR-' . $item->id }}
                                            </div>
                                        </td>

                                        {{-- SUPPLIER --}}
                                        <td>
                                            <div class="fw-semibold text-dark mb-1">
                                                {{ optional($item->get_supplier)->name ?? 'N/A' }}
                                            </div>
                                            @if(optional($item->get_supplier)->phone)
                                                <div class="text-muted small d-flex align-items-center gap-1">
                                                    <i class="ri-phone-line text-secondary"></i>
                                                    <span>{{ $item->get_supplier->phone }}</span>
                                                </div>
                                            @endif
                                        </td>

                                        {{-- PURCHASED ITEMS (Inner Table) --}}
                                        <td>
                                            @if($item->purchase_items && $item->purchase_items->isNotEmpty())
                                                <div class="table-responsive">
                                                    <table class="table items-inner-table">
                                                        <thead>
                                                            <tr>
                                                                <th>Product</th>
                                                                <th class="text-center" style="width: 50px;">Qty</th>
                                                                <th class="text-end" style="width: 80px;">Price</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($item->purchase_items as $pItem)
                                                                <tr>
                                                                    <td>
                                                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 190px;" title="{{ optional($pItem->get_product)->name }}">
                                                                            {{ optional($pItem->get_product)->name ?? 'Product' }}
                                                                        </div>
                                                                        @if($pItem->sku || $pItem->item_code)
                                                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                                                #{{ $pItem->sku ?: $pItem->item_code }}
                                                                            </div>
                                                                        @endif
                                                                    </td>
                                                                    <td class="text-center fw-medium text-dark">
                                                                        {{ $pItem->purchase_qty ?? $pItem->quantity }}
                                                                    </td>
                                                                    <td class="text-end fw-medium text-dark">
                                                                        {{ $currency }}{{ number_format($pItem->purchase_cost, 2) }}
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <span class="text-muted small">No items recorded</span>
                                            @endif
                                        </td>

                                        {{-- AMOUNT DETAILS --}}
                                        <td>
                                            <div class="fw-bold text-dark fs-14 mb-1">
                                                {{ $currency }}{{ number_format($item->sub_total, 2) }}
                                            </div>
                                            <div class="small text-success fw-medium mb-1">
                                                Paid: {{ $currency }}{{ number_format($item->paid_amount ?? 0, 2) }}
                                            </div>
                                            <div class="small text-danger fw-medium mb-2">
                                                Due: {{ $currency }}{{ number_format($item->due_amount ?? ($item->sub_total - ($item->paid_amount ?? 0)), 2) }}
                                            </div>
                                            @if($item->payment_mode)
                                                <span class="payment-mode-badge">
                                                    <i class="ri-bank-card-line text-primary"></i> {{ ucfirst($item->payment_mode) }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- STATUS --}}
                                        <td class="text-center">
                                            @if($item->status == 1)
                                                <span class="badge-status-received">
                                                    <i class="ri-checkbox-circle-line"></i> Received
                                                </span>
                                            @elseif($item->status == 2)
                                                <span class="badge-status-partial">
                                                    <i class="ri-time-line"></i> Partial
                                                </span>
                                            @else
                                                <span class="badge-status-ordered">
                                                    <i class="ri-hourglass-line"></i> Ordered
                                                </span>
                                            @endif
                                        </td>

                                        {{-- ACTION --}}
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-2">
                                                <a href="javascript:void(0);" class="btn btn-sm btn-icon btn-light text-primary border view_btn" data-id="{{ $item->id }}" title="View Purchase">
                                                    <i class="ri-eye-line"></i>
                                                </a>

                                                @if($item->status == 1)
                                                    <a href="{{ route('purchase.print.stickers', $item->id) }}"
                                                       target="_blank"
                                                       class="btn btn-sm btn-icon btn-light text-warning border"
                                                       title="Print Stickers">
                                                        <i class="ri-price-tag-3-line"></i>
                                                    </a>
                                                @endif

                                                @if($item->status == 0)
                                                    <a href="{{ route('purchase.edit', $item->id) }}" class="btn btn-sm btn-icon btn-light text-info border" title="Edit Purchase">
                                                        <i class="ri-edit-line"></i>
                                                    </a>
                                                    <a href="javascript:void(0);" onclick="deleteForm({{ $item->id }})" class="btn btn-sm btn-icon btn-light text-danger border" title="Delete Purchase">
                                                        <i class="ri-delete-bin-line"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">
                                            <div class="mb-2"><i class="ri-inbox-line fs-32 text-muted"></i></div>
                                            <div class="fw-semibold">No purchase records found</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if($purchases->hasPages())
                        <div class="p-3 border-top d-flex justify-content-end">
                            {{ $purchases->links('backEnd.includes.paginate') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- View Modal -->
    <div class="modal fade" id="view" aria-labelledby="purchaseViewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="purchaseViewModalLabel"><i class="ri-file-list-3-line me-1 text-primary"></i>Purchase Item(s)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3" id="purchase_item_view">
                    <div class="text-center py-4"><i class="ri-loader-4-line ri-spin fs-24 text-primary"></i></div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
    <script>
        function deleteForm(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to delete this purchase record?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('purchase.delete') }}",
                        type: "GET",
                        data: { id: id },
                        success: function (data) {
                            location.reload();
                        },
                        error: function () {
                            Swal.fire('Error', 'Failed to delete purchase record.', 'error');
                        }
                    });
                }
            });
        }

        $(document).on('click', '.view_btn', function () {
            $('#purchase_item_view').html('<div class="text-center py-4"><i class="ri-loader-4-line ri-spin fs-24 text-primary"></i></div>');
            $('#view').modal('show');
            $.ajax({
                url: "{{ route('supplier.ajax.get.purchase.items') }}",
                type: "GET",
                data: { _token: `{{ csrf_token() }}`, id: $(this).data('id') },
                success: function (data) {
                    $('#purchase_item_view').html(data);
                },
                error: function() {
                    $('#purchase_item_view').html('<div class="text-center text-danger py-4">Failed to load purchase items.</div>');
                }
            });
        });
    </script>
@endsection



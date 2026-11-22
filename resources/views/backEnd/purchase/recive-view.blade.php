@php
    $totalPurchaseQty = $data->purchase_items->sum('purchase_qty');
    $totalReceivedQty = $data->purchase_items->sum('recived_qty');
    $totalRemaining   = max(0, $totalPurchaseQty - $totalReceivedQty);
    $isComplete       = ($totalRemaining <= 0 && $totalPurchaseQty > 0) || $data->status == 1;
@endphp

<div class="purchase-receive-modal-content">
    {{-- Header Info Section --}}
    <div class="rcv-header-summary mb-3 p-3 rounded-3">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-3">
                <div class="rcv-label">VOUCHER / MEMO NO</div>
                <div class="rcv-value fw-bold text-dark fs-14">
                    {{ $data->memo_number ? (Str::startsWith($data->memo_number, '#') ? $data->memo_number : '#' . $data->memo_number) : '#PUR-' . str_pad($data->id, 5, '0', STR_PAD_LEFT) }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rcv-label">SUPPLIER</div>
                <div class="rcv-value fw-bold text-dark fs-14">
                    {{ $data->get_supplier->name ?? 'N/A' }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rcv-label">PURCHASE DATE</div>
                <div class="rcv-value fw-bold text-dark fs-14">
                    {{ date('d M Y', strtotime($data->date)) }}
                </div>
            </div>
            <div class="col-6 col-md-3 text-md-end">
                <div class="rcv-label">RECEIVE STATUS</div>
                <div class="rcv-value mt-1">
                    @if($isComplete)
                        <span class="badge-rcv-pill badge-rcv-fully">
                            <i class="ri-checkbox-circle-fill"></i> Fully Received
                        </span>
                    @elseif($totalReceivedQty > 0)
                        <span class="badge-rcv-pill badge-rcv-partial">
                            <i class="ri-pie-chart-2-fill"></i> Partially Received
                        </span>
                    @else
                        <span class="badge-rcv-pill badge-rcv-pending">
                            <i class="ri-time-fill"></i> Pending Receive
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Alert Notification Banner --}}
    @if($isComplete)
        <div class="rcv-alert-banner rcv-alert-complete mb-3 d-flex align-items-center gap-3">
            <div class="rcv-alert-icon">
                <i class="ri-checkbox-circle-fill fs-20 text-success"></i>
            </div>
            <div>
                <strong class="d-block text-success fw-bold fs-13 mb-0">Stock Receiving Complete!</strong>
                <span class="text-muted fs-12">All items in this purchase order have been received into active stock inventory.</span>
            </div>
        </div>
    @else
        <div class="rcv-alert-banner rcv-alert-pending mb-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="rcv-alert-icon">
                    <i class="ri-information-fill fs-20 text-primary"></i>
                </div>
                <div>
                    <strong class="d-block text-primary fw-bold fs-13 mb-0">Stock Receiving in Progress</strong>
                    <span class="text-muted fs-12">Enter received quantities below and save to add them into active warehouse inventory.</span>
                </div>
            </div>
            @if($totalRemaining > 0)
                <button type="button" class="btn btn-sm btn-primary-gradient px-3 fw-semibold shadow-sm" id="save-all" data-purchase-id="{{ $data->id }}">
                    <i class="ri-check-double-line me-1"></i> Receive All ({{ $totalRemaining }})
                </button>
            @endif
        </div>
    @endif

    {{-- Items Table --}}
    <div class="table-responsive rcv-items-table-wrapper rounded-3 mb-3 border">
        <table class="table table-bordered table-hover align-middle mb-0 rcv-modal-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 45px;">SL</th>
                    <th>PRODUCT DETAILS</th>
                    <th class="text-center" style="width: 130px;">PURCHASE QTY</th>
                    <th class="text-center" style="width: 140px;">RECEIVED</th>
                    <th class="text-center" style="width: 120px;">REMAINING</th>
                    <th class="text-center" style="width: 130px;">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data->purchase_items as $item)
                    @php
                        $rem = max(0, $item->purchase_qty - $item->recived_qty);
                        $pct = $item->purchase_qty > 0 ? min(100, round(($item->recived_qty / $item->purchase_qty) * 100)) : 0;
                        $skuDisplay = $item->sku ?: ($item->item_code ?: 'single');
                    @endphp
                    <tr id="modal-row-{{ $item->id }}" class="rcv-item-row {{ $rem == 0 ? 'row-complete' : '' }}">
                        <td class="text-center text-muted fw-semibold">{{ $loop->iteration }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <span class="fw-bold text-dark fs-13">{{ $item->get_product->name ?? 'Product' }}</span>
                                <span class="rcv-sku-pill">#{{ $skuDisplay }}</span>
                            </div>
                            <div class="progress rcv-progress-bar-line">
                                <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : ($pct > 0 ? 'bg-primary' : 'bg-secondary') }}"
                                     id="item-progress-{{ $item->id }}"
                                     role="progressbar"
                                     style="width: {{ $pct }}%;"
                                     aria-valuenow="{{ $pct }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100"></div>
                            </div>
                        </td>
                        <td class="text-center fw-bold text-dark fs-14">
                            {{ $item->purchase_qty }}
                        </td>
                        <td class="text-center">
                            <span class="rcv-qty-badge-received" id="display-received-{{ $item->id }}">
                                {{ $item->recived_qty }}
                            </span>
                        </td>
                        <td class="text-center fw-bold fs-13" id="display-remaining-{{ $item->id }}" style="color: {{ $rem > 0 ? '#f59e0b' : '#64748b' }};">
                            {{ $rem }}
                        </td>
                        <td class="text-center" id="action-container-{{ $item->id }}">
                            @if($rem <= 0)
                                <span class="badge-item-done">
                                    <i class="ri-check-line"></i> Done
                                </span>
                            @else
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <input type="number"
                                           class="form-control form-control-sm text-center receive-input-field"
                                           id="input-receive-{{ $item->id }}"
                                           data-id="{{ $item->id }}"
                                           data-max="{{ $rem }}"
                                           data-purchase-qty="{{ $item->purchase_qty }}"
                                           min="1"
                                           max="{{ $rem }}"
                                           value="{{ $rem }}"
                                           style="width: 60px; height: 32px; font-size: 0.85rem;">
                                    <button type="button"
                                            class="btn btn-sm btn-success-gradient save-receive-single px-2 py-1"
                                            id="btn-save-{{ $item->id }}"
                                            data-id="{{ $item->id }}"
                                            title="Receive Stock">
                                        <i class="ri-download-2-line"></i>
                                    </button>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-danger py-4">No items found for this purchase order.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer Actions --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary view_batches_btn fw-semibold d-inline-flex align-items-center gap-1" data-id="{{ $data->id }}" data-bs-dismiss="modal">
                <i class="ri-list-check-2"></i> View Batches (Stickers)
            </button>
            <a href="{{ route('purchase.print.stickers', $data->id) }}" target="_blank" class="btn btn-sm btn-warning-gradient fw-semibold text-dark d-inline-flex align-items-center gap-1 shadow-sm">
                <i class="ri-printer-line"></i> Print Stickers
            </a>
        </div>
        <button type="button" class="btn btn-modal-indigo px-4 py-2 fw-semibold" data-bs-dismiss="modal">
            Close
        </button>
    </div>
</div>

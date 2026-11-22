@php
    $currency = $setting->currency_sign ?? '৳';
    $totalBatches = $batches->count();
    $soldBatches = $batches->where('is_sold', true)->count();
    $availableBatches = $totalBatches - $soldBatches;
@endphp

<div class="purchase-batches-modal-content">
    {{-- Header Summary Box --}}
    <div class="rcv-header-summary mb-3 p-3 rounded-3">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-3">
                <div class="rcv-label">VOUCHER / MEMO NO</div>
                <div class="rcv-value fw-bold text-dark fs-14 font-monospace">
                    {{ $purchase->memo_number ? (Str::startsWith($purchase->memo_number, '#') ? $purchase->memo_number : '#' . $purchase->memo_number) : '#PUR-' . str_pad($purchase->id, 5, '0', STR_PAD_LEFT) }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rcv-label">SUPPLIER</div>
                <div class="rcv-value fw-bold text-dark fs-14">
                    {{ $purchase->get_supplier->name ?? 'N/A' }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="rcv-label">PURCHASE DATE</div>
                <div class="rcv-value fw-bold text-dark fs-14">
                    {{ date('d M Y', strtotime($purchase->date)) }}
                </div>
            </div>
            <div class="col-6 col-md-3 text-md-end">
                <div class="rcv-label">BATCH INVENTORY</div>
                <div class="d-flex align-items-center justify-content-md-end gap-1 mt-1">
                    <span class="badge bg-success-transparent text-success border border-success-subtle fw-semibold px-2 py-1 fs-12" title="Available in Stock">
                        <i class="ri-checkbox-circle-line me-1"></i> {{ $availableBatches }} Available
                    </span>
                    @if($soldBatches > 0)
                        <span class="badge bg-secondary-transparent text-secondary border border-secondary-subtle fw-semibold px-2 py-1 fs-12" title="Sold">
                            <i class="ri-shopping-bag-3-line me-1"></i> {{ $soldBatches }} Sold
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Action Toolbar & Search --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <div class="input-group input-group-sm" style="min-width: 220px;">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="ri-search-line"></i>
                </span>
                <input type="text" id="batch-filter-input" class="form-control border-start-0" placeholder="Filter sticker code, product...">
            </div>
            <span class="text-muted fs-12 fw-semibold" id="batch-count-display">
                Showing {{ $totalBatches }} {{ Str::plural('batch', $totalBatches) }}
            </span>
        </div>

        @if($totalBatches > 0)
            <a href="{{ route('purchase.print.stickers', $purchase->id) }}" target="_blank" class="btn btn-sm btn-warning-gradient fw-semibold shadow-sm text-dark d-inline-flex align-items-center gap-1">
                <i class="ri-printer-line"></i> Print All Stickers ({{ $totalBatches }})
            </a>
        @endif
    </div>

    {{-- Batches Table --}}
    <div class="table-responsive rounded-3 border mb-3" style="max-height: 480px; overflow-y: auto;">
        <table class="table table-bordered table-hover align-middle mb-0" id="batches-modal-table">
            <thead class="sticky-top bg-light shadow-sm">
                <tr class="text-uppercase fs-11 text-muted">
                    <th class="text-center" style="width: 45px;">SL</th>
                    <th style="min-width: 170px;">STICKER CODE</th>
                    <th style="min-width: 200px;">PRODUCT DETAILS</th>
                    <th class="text-center" style="width: 100px;">COST</th>
                    <th class="text-center" style="width: 100px;">STATUS</th>
                    <th class="text-center" style="width: 90px;">SCANS</th>
                    <th style="width: 140px;">CREATED AT</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $batch)
                    @php
                        $product = optional($batch->purchaseItem)->get_product;
                        $productName = $product ? $product->name : ($batch->item_code ?? 'Product');
                        $skuDisplay = optional($batch->purchaseItem)->sku ?: ($batch->item_code ?: 'single');
                        $cost = optional($batch->purchaseItem)->purchase_cost;
                    @endphp
                    <tr class="batch-table-row">
                        <td class="text-center text-muted fw-semibold fs-12">{{ $loop->iteration }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-transparent text-primary border border-primary-subtle font-monospace fs-13 fw-bold px-2 py-1">
                                    {{ $batch->sticker_code }}
                                </span>
                                <button type="button" class="btn btn-sm btn-icon btn-light text-muted copy-code-btn" data-code="{{ $batch->sticker_code }}" title="Copy Code">
                                    <i class="ri-file-copy-line"></i>
                                </button>
                            </div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark fs-13">{{ $productName }}</div>
                            <div class="text-muted fs-11">
                                <span class="badge bg-light text-muted border">#{{ $skuDisplay }}</span>
                                @if($batch->item_code && $batch->item_code != $skuDisplay)
                                    <span class="ms-1 font-monospace">Code: {{ $batch->item_code }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center fw-semibold text-dark fs-12">
                            {{ $cost ? $currency . number_format($cost, 2) : '—' }}
                        </td>
                        <td class="text-center">
                            @if($batch->is_sold)
                                <span class="badge bg-secondary-transparent text-secondary border border-secondary-subtle px-2 py-1 fs-11" title="Sold Invoice: {{ $batch->invoice_id ?? 'N/A' }}">
                                    <i class="ri-shopping-cart-2-line me-1"></i> Sold
                                </span>
                            @else
                                <span class="badge bg-success-transparent text-success border border-success-subtle px-2 py-1 fs-11">
                                    <i class="ri-checkbox-circle-line me-1"></i> In Stock
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border px-2 py-1 fs-11">
                                {{ $batch->scan_count ?? 0 }}
                            </span>
                        </td>
                        <td class="text-muted fs-12">
                            {{ $batch->created_at ? $batch->created_at->format('d M Y, h:i A') : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="ri-barcode-box-line fs-32 text-secondary d-block mb-2"></i>
                            <h6 class="fw-semibold mb-1">No Batches Generated Yet</h6>
                            <p class="fs-12 text-muted mb-0">Sticker batches are automatically generated when purchase items are received.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer Actions --}}
    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
        <span class="text-muted fs-12">
            Each batch represents 1 physical unit sticker with unique barcode/QR code.
        </span>
        <div class="d-flex align-items-center gap-2">
            @if($totalBatches > 0)
                <a href="{{ route('purchase.print.stickers', $purchase->id) }}" target="_blank" class="btn btn-warning-gradient btn-sm fw-semibold text-dark">
                    <i class="ri-printer-line me-1"></i> Print Stickers
                </a>
            @endif
            <button type="button" class="btn btn-light border btn-sm px-3 fw-semibold text-muted" data-bs-dismiss="modal">
                Close
            </button>
        </div>
    </div>
</div>

<script>
    // Real-time batch search inside modal
    $('#batch-filter-input').on('keyup', function() {
        const val = $(this).val().toLowerCase();
        let visibleCount = 0;
        $('#batches-modal-table tbody tr.batch-table-row').each(function() {
            const text = $(this).text().toLowerCase();
            const match = text.indexOf(val) > -1;
            $(this).toggle(match);
            if (match) visibleCount++;
        });
        $('#batch-count-display').text(`Showing ${visibleCount} batch(es)`);
    });

    // Copy sticker code to clipboard
    $('.copy-code-btn').on('click', function(e) {
        e.preventDefault();
        const code = $(this).data('code');
        navigator.clipboard.writeText(code).then(() => {
            if (typeof toastr !== 'undefined') {
                toastr.success(`Copied: ${code}`);
            } else {
                alert(`Copied: ${code}`);
            }
        });
    });
</script>

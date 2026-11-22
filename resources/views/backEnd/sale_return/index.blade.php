@extends('backEnd.layouts.master')
@section('title', 'Return Received')

@section('css')
    <style>
        .table td, .table th { padding: 7px 8px; vertical-align: middle; }
        .courier-badge { font-size: 0.78rem; padding: 4px 8px; border-radius: 6px; }
        .tracking-code-pill { font-family: monospace; font-size: 0.82rem; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #334155; }
    </style>
@endsection

@section('body')
    <div class="row">
        {{-- ── Left Column: Return Scan & Processing Queue ── --}}
        <div class="col-md-6">
            <div class="card custom-card">
                <div class="card-header justify-content-between py-2" style="background-color: #f9d6d0 !important; color: #9f1239; border-radius: 10px 10px 0 0">
                    <div class="card-title fw-bold" style="font-size: 15px">
                        <i class="ri-barcode-box-line me-1"></i> Return Parcel Scan
                    </div>
                </div>
                <div class="card-body pt-2" style="height: calc(100vh - 130px); overflow-y: auto;">
                    <form action="{{ route('return.receive.add.temp') }}" method="get" id="returnScanForm" class="mb-2">
                        <input type="text" name="scaning" class="form-control form-control-sm" required
                            id="scaning" value="{{ request()->query('scaning') ?? request()->query('query') }}"
                            placeholder="Scan Barcode / Invoice / Tracking No" autocomplete="off" autofocus>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                        <span class="text-muted small">
                            Processing Queue: <strong id="queueCount">{{ count($processing) }}</strong> parcel(s)
                        </span>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnDeleteSelectedQueue">
                                <i class="ri-delete-bin-line me-1"></i> Delete Selected (<span id="selectedQueueCount">0</span>)
                            </button>
                            <button class="btn btn-danger btn-sm {{ count($processing) > 0 ? '' : 'd-none' }}" id="submitToReturn">
                                <i class='bx bx-check-circle'></i> Finish Return Receive
                            </button>
                        </div>
                    </div>

                    <div id="queueTableContainer" class="{{ count($processing) > 0 ? '' : 'd-none' }}">
                        <div class="table-responsive">
                            <table id="returnQueueTable" class="table table-bordered text-wrap align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="3%" class="text-center">
                                            <input type="checkbox" id="selectAllQueueCheck" class="form-check-input" title="Select All">
                                        </th>
                                        <th width="4%">SL</th>
                                        <th>Invoice No</th>
                                        <th>Items</th>
                                        <th>Courier</th>
                                        <th class="text-center">Result</th>
                                        <th width="5%" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($processing as $parcel)
                                        @php
                                            if (!empty($parcel->items_payload) && is_array($parcel->items_payload)) {
                                                $itemsData = collect($parcel->items_payload);
                                            } else {
                                                $saleItems = ($parcel->get_sale && $parcel->get_sale->sale_items) ? $parcel->get_sale->sale_items : collect();
                                                $itemsData = $saleItems->map(function($si) {
                                                    $qty = (int) (($si->quantity ?: 1) * (($si->item_out && $si->item_out > 0) ? $si->item_out : 1));
                                                    return [
                                                        'sale_item_id'   => $si->id,
                                                        'product_id'     => $si->product_id,
                                                        'product_name'   => optional($si->get_product)->name ?? 'Product #' . $si->product_id,
                                                        'sku'            => $si->sku ?? (optional($si->get_product)->sku ?? ''),
                                                        'sold_qty'       => $qty,
                                                        'quantity'       => $qty,
                                                        'unit_price'     => (float) ($si->unit_price ?? 0),
                                                        'is_restockable' => 1,
                                                        'selected'       => true,
                                                    ];
                                                });
                                            }
                                            $selectedCount = $itemsData->where('selected', true)->count();
                                            $isCustomSaved = !empty($parcel->items_payload);
                                        @endphp
                                        <tr id="queue-row-{{ $parcel->id }}"
                                            data-id="{{ optional($parcel->get_sale)->id ?? $parcel->sale_id }}"
                                            data-return-id="{{ $parcel->id }}"
                                            data-invoice="{{ optional($parcel->get_sale)->invoice_no ?? '—' }}"
                                            data-customer="{{ optional($parcel->get_sale)->customer_name ?? (optional($parcel->customer)->name ?? '—') }}"
                                            data-phone="{{ optional($parcel->get_sale)->customer_phone ?? '' }}"
                                            data-return-reason="{{ $parcel->return_reason ?? 'Parcel Return' }}"
                                            data-refund-amount="{{ (float)($parcel->refund_amount ?? 0) }}"
                                            data-items="{{ json_encode($itemsData) }}">
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input queue-item-check" value="{{ $parcel->id }}">
                                            </td>
                                            <td class="row-sl">{{ $loop->iteration }}</td>
                                            <td class="text-nowrap fw-semibold">
                                                {{ optional($parcel->get_sale)->invoice_no ?? '—' }}
                                                <div class="small text-muted">
                                                    {{ optional($parcel->get_sale)->consignment_id ?? (optional($parcel->get_sale)->courier_tracking_code ?? '') }}
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-1">
                                                    <span class="badge {{ $isCustomSaved ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} item-count-badge">
                                                        {{ $selectedCount }} Item(s){{ $isCustomSaved ? ' Selected' : '' }}
                                                    </span>
                                                    <button type="button" class="btn btn-outline-primary btn-xs py-0 px-1 open-items-modal-btn" title="Customize Return Items">
                                                        <i class="ri-edit-line"></i> Select
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="courier-name">
                                                <span class="badge bg-primary-subtle text-primary courier-badge">
                                                    {{ optional(optional($parcel->get_sale)->get_courier)->name ?? '---' }}
                                                </span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="spinner-border spinner-border-sm d-none" role="status">
                                                    <span class="visually-hidden">Loading...</span>
                                                </div>
                                                <span class="result-text badge bg-warning-subtle text-warning">Pending</span>
                                            </td>
                                            <td class="text-center align-middle">
                                                <button type="button" class="btn btn-outline-danger btn-xs py-0 px-1 btn-delete-single-queue" data-id="{{ $parcel->id }}" data-invoice="{{ optional($parcel->get_sale)->invoice_no ?? '' }}" title="Delete from Queue">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Right Column: Return History & Records ── --}}
        <div class="col-md-6">
            <div class="card custom-card">
                <div class="card-header justify-content-between py-2" style="background-color: #26bf943d !important; color: green">
                    <div class="card-title">
                        Total Return Received: <strong>{{ count($parcels) }}</strong>
                    </div>
                    <a href="{{ route('return.receive.clear.temp') }}" onclick="return confirm('Are you sure to clear?')"
                        class="btn btn-sm btn-danger btn-wave waves-effect waves-light">
                        <i class="ti ti-refresh-dot d-inline-block"></i> Clear
                    </a>
                </div>
                <div class="card-body pt-2" style="height: calc(100vh - 130px); overflow-y: auto;">
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-2 flex-wrap">
                        <div>
                            <a href="javascript:void(0)" class="btn btn-sm btn-info print"><i class="ti ti-printer"></i> Print</a>
                            <a href="javascript:void(0)" class="btn btn-sm btn-primary print2"><i class="ti ti-printer"></i> Print 2</a>
                            <a href="{{ route('return.receive.csv.export', 'courier=' . request()->query('courier')) }}" class="btn btn-sm btn-warning"><i class="ti ti-file-text"></i> CSV</a>
                        </div>
                        <form action="" method="get" class="d-flex align-items-center gap-1 flex-wrap mb-0">
                            <select name="courier" id="courier" class="form-select form-select-sm" style="width:130px;">
                                <option value="">--All Couriers--</option>
                                @foreach ($couriers as $courier_id => $courier_name)
                                    <option value="{{ $courier_id }}" {{ request()->query('courier') == $courier_id ? 'selected' : '' }}>{{ $courier_name }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Invoice / Tracking" value="{{ request()->query('search') }}" style="width: 120px;">
                            <button type="submit" class="btn btn-success btn-sm"><i class="ti ti-search"></i></button>
                            <a href="{{ route('return.receive') }}" class="btn btn-dark btn-sm"><i class="ti ti-refresh"></i></a>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table id="mytable" class="table table-bordered text-wrap">
                            <thead class="table-dark">
                                <tr>
                                    <th width="1%">SL</th>
                                    <th>Invoice No</th>
                                    <th>Courier</th>
                                    <th>Consignment ID</th>
                                    <th>Status</th>
                                    <th>Received Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($parcels as $parcel)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="text-nowrap fw-semibold">{{ optional($parcel->get_sale)->invoice_no ?? '—' }}</td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary courier-badge">
                                                {{ optional(optional($parcel->get_sale)->get_courier)->name ?? '---' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="tracking-code-pill">
                                                {{ optional($parcel->get_sale)->consignment_id ?? (optional($parcel->get_sale)->courier_tracking_code ?? '—') }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success">Return Received</span>
                                        </td>
                                        <td class="small text-muted">{{ date('d-m-Y h:i:s A', strtotime($parcel->created_at)) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-danger text-center">No Data Available</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Item Customization Modal ── --}}
    <div class="modal fade" id="returnItemModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light py-2">
                    <h6 class="modal-title fw-bold">
                        <i class="ri-boxing-line me-1 text-primary"></i>
                        Return Items — Invoice #<span id="modalInvoiceNo" class="text-danger"></span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-2 px-1 text-muted small">
                        Customer: <strong id="modalCustomerName">—</strong> <span id="modalCustomerPhone" class="ms-1"></span>
                    </div>

                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-bordered mb-0 align-middle" id="modalItemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%" class="text-center">
                                        <input type="checkbox" id="selectAllModalCheck" class="form-check-input" checked title="Select All">
                                    </th>
                                    <th>Product / SKU</th>
                                    <th width="12%" class="text-center">Sold Qty</th>
                                    <th width="15%" class="text-center">Return Qty</th>
                                    <th width="15%" class="text-end">Unit Price</th>
                                    <th width="28%">Restock Condition</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div class="row mt-3 g-2">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold mb-1">Return Reason / Note:</label>
                            <input type="text" id="modalReturnReason" class="form-control form-control-sm" placeholder="e.g., Customer return" value="Parcel Return">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold mb-1">Refund Amount:</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">TK</span>
                                <input type="number" id="modalRefundAmount" class="form-control form-control-sm" min="0" step="0.01" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-2 bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnSaveModalSelection">
                        <i class="ri-check-line me-1"></i> Save Selection
                    </button>
                </div>
            </div>
        </div>
    </div>

    <audio id="errorSound" preload="auto">
        <source src="{{ asset('backEnd/assets/error-2.mp3') }}" type="audio/mpeg">
    </audio>
@endsection

@section('js')
    <script>
        $(document).ready(function() {
            toastr.options = { "positionClass": "toast-top-center" };
            $('#scaning').focus();

            var isProcessing = false;
            var currentEditingRow = null;
            var itemModal = new bootstrap.Modal(document.getElementById('returnItemModal'));

            // ── Notifications ──
            @if (session()->has('received_success_msg') || session()->has('success'))
                toastr.success("{{ session('received_success_msg') ?? session('success') }}");
            @endif

            @if (session()->has('already_exist_error'))
                toastr.error("{{ session('already_exist_error') }}");
                document.getElementById('errorSound')?.play().catch(() => {});
            @endif

            // ── Print Popup ──
            $(document).on('click', '.print', function() {
                $.post('{{ route('return.receive.print') }}', { _token: '{{ csrf_token() }}', courier: $('#courier').val() }, function(data) {
                    var win = window.open("");
                    win.document.write(data);
                    win.document.close();
                });
            });

            $(document).on('click', '.print2', function() {
                $.post('{{ route('return.receive.print2') }}', { _token: '{{ csrf_token() }}', courier: $('#courier').val() }, function(data) {
                    var win = window.open("");
                    win.document.write(data);
                    win.document.close();
                });
            });

            // ── Open Items Customization Modal ──
            function openItemsModal($row) {
                if (!$row || !$row.length) return;
                currentEditingRow = $row;

                $('#modalInvoiceNo').text($row.data('invoice'));
                $('#modalCustomerName').text($row.data('customer'));
                $('#modalCustomerPhone').text($row.data('phone') ? '(' + $row.data('phone') + ')' : '');
                $('#modalReturnReason').val($row.data('return-reason') || 'Parcel Return');
                $('#modalRefundAmount').val($row.data('refund-amount') || 0);

                var raw = $row.attr('data-items');
                var items = [];
                try { items = typeof raw === 'string' ? JSON.parse(raw) : (raw || []); } catch(e) {}

                var tbody = $('#modalItemsTable tbody').empty();
                if (!items.length) {
                    tbody.append('<tr><td colspan="6" class="text-center text-muted py-2">No items found for this invoice.</td></tr>');
                } else {
                    items.forEach(function(item) {
                        var isChecked = item.selected !== false;
                        var isRestock = (item.is_restockable !== false && item.is_restockable != 0);

                        tbody.append(`
                            <tr data-sale-item-id="${item.sale_item_id}">
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input item-select-check" ${isChecked ? 'checked' : ''}>
                                </td>
                                <td>
                                    <div class="fw-semibold">${item.product_name}</div>
                                    <small class="text-muted">SKU: <span class="badge bg-light text-dark">${item.sku || 'N/A'}</span></small>
                                </td>
                                <td class="text-center"><span class="badge bg-secondary-subtle text-secondary">${item.sold_qty}</span></td>
                                <td class="text-center">
                                    <input type="number" class="form-control form-control-sm text-center item-return-qty" min="1" max="${item.sold_qty}" value="${item.quantity || item.sold_qty}">
                                </td>
                                <td class="text-end">TK ${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                                <td>
                                    <select class="form-select form-select-sm item-restock-select">
                                        <option value="1" ${isRestock ? 'selected' : ''}>✅ Restock (In Stock)</option>
                                        <option value="0" ${!isRestock ? 'selected' : ''}>❌ Damaged (No Stock)</option>
                                    </select>
                                </td>
                            </tr>
                        `);
                    });
                }
                itemModal.show();
            }

            $(document).on('click', '.open-items-modal-btn', function() {
                openItemsModal($(this).closest('tr'));
            });

            // ── Auto Open Modal if open_modal_sale_id in Session ──
            @if (session()->has('open_modal_sale_id'))
                openItemsModal($('#returnQueueTable tbody tr[data-id="{{ session('open_modal_sale_id') }}"]'));
            @endif

            // ── Intercept Scan Form if Item Already in Queue Table ──
            $('#returnScanForm').on('submit', function(e) {
                var val = $.trim($('#scaning').val());
                if (!val) return;

                var $matchedRow = $('#returnQueueTable tbody tr').filter(function() {
                    var inv = $.trim($(this).data('invoice'));
                    return inv === val || $(this).text().indexOf(val) !== -1;
                }).first();

                if ($matchedRow.length) {
                    e.preventDefault();
                    toastr.error('Already Exists in Return Queue!');
                    document.getElementById('errorSound')?.play().catch(() => {});
                    $('#scaning').val('').focus();
                }
            });

            // ── Select All Checkbox ──
            $('#selectAllModalCheck').on('change', function() {
                $('.item-select-check').prop('checked', $(this).is(':checked'));
            });

            // ── Save Modal Selection to Database ──
            $('#btnSaveModalSelection').on('click', function() {
                if (!currentEditingRow) return;
                var selectedItems = [];

                $('#modalItemsTable tbody tr').each(function() {
                    var tr = $(this);
                    var saleItemId = tr.data('sale-item-id');
                    if (saleItemId && tr.find('.item-select-check').is(':checked')) {
                        selectedItems.push({
                            sale_item_id: saleItemId,
                            quantity: parseInt(tr.find('.item-return-qty').val()) || 1,
                            is_restockable: tr.find('.item-restock-select').val() === "1" ? 1 : 0
                        });
                    }
                });

                if (!selectedItems.length) return alert("⚠️ Please select at least 1 item to return.");

                var raw = currentEditingRow.attr('data-items');
                var items = [];
                try { items = typeof raw === 'string' ? JSON.parse(raw) : (raw || []); } catch(e) {}

                items.forEach(function(it) {
                    var match = selectedItems.find(s => s.sale_item_id == it.sale_item_id);
                    it.selected = !!match;
                    if (match) {
                        it.quantity = match.quantity;
                        it.is_restockable = match.is_restockable;
                    }
                });

                var saleId = currentEditingRow.data('id');
                var returnReason = $('#modalReturnReason').val();
                var refundAmount = parseFloat($('#modalRefundAmount').val()) || 0;

                var $saveBtn = $('#btnSaveModalSelection');
                $saveBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');

                $.ajax({
                    url: "{{ route('return.receive.save.modal') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        sale_id: saleId,
                        return_reason: returnReason,
                        refund_amount: refundAmount,
                        items: items
                    },
                    success: function(res) {
                        $saveBtn.prop('disabled', false).html('<i class="ri-check-line me-1"></i> Save Selection');
                        if (res.status) {
                            currentEditingRow.attr('data-items', JSON.stringify(items));
                            currentEditingRow.data('return-reason', returnReason);
                            currentEditingRow.data('refund-amount', refundAmount);

                            currentEditingRow.find('.item-count-badge')
                                .text(selectedItems.length + ' Item(s) Selected')
                                .removeClass('bg-secondary-subtle text-secondary')
                                .addClass('bg-success-subtle text-success');

                            toastr.success(res.message || ("Saved selection for " + currentEditingRow.data('invoice')));
                            itemModal.hide();
                        } else {
                            toastr.error(res.message || "Error saving selection.");
                        }
                    },
                    error: function(xhr) {
                        $saveBtn.prop('disabled', false).html('<i class="ri-check-line me-1"></i> Save Selection');
                        toastr.error("Failed to save selection to database.");
                    }
                });
            });

            // ── Enter Key Press Inside Modal Saves & Closes Modal ──
            $('#returnItemModal').on('keydown', function(e) {
                if ((e.key === 'Enter' || e.keyCode === 13) && !$(e.target).is('textarea, button')) {
                    e.preventDefault();
                    $('#btnSaveModalSelection').trigger('click');
                }
            });

            // ── Focus Management for Modal ──
            $('#returnItemModal').on('shown.bs.modal', function() {
                $(this).find('.item-return-qty, input[type="number"]').first().focus().select();
            }).on('hidden.bs.modal', function() {
                $('#scaning').focus().select();
            });

            // ── Queue Selection & Dynamic Counter Management ──
            function refreshQueueSelection() {
                var total = $('#returnQueueTable tbody tr').length;
                var checked = $('.queue-item-check:checked').length;

                $('#selectedQueueCount').text(checked);
                if (checked > 0) {
                    $('#btnDeleteSelectedQueue').removeClass('d-none');
                } else {
                    $('#btnDeleteSelectedQueue').addClass('d-none');
                }

                if (total > 0 && checked === total) {
                    $('#selectAllQueueCheck').prop('checked', true);
                } else {
                    $('#selectAllQueueCheck').prop('checked', false);
                }
            }

            function updateQueueState() {
                var rows = $('#returnQueueTable tbody tr');
                var count = rows.length;
                $('#queueCount').text(count);

                rows.each(function(index) {
                    $(this).find('.row-sl').text(index + 1);
                });

                if (count === 0) {
                    $('#queueTableContainer').addClass('d-none');
                    $('#submitToReturn').addClass('d-none');
                    $('#btnDeleteSelectedQueue').addClass('d-none');
                    $('#selectAllQueueCheck').prop('checked', false);
                } else {
                    $('#queueTableContainer').removeClass('d-none');
                    $('#submitToReturn').removeClass('d-none').prop('disabled', false);
                }

                refreshQueueSelection();
            }

            // ── Toggle Select All Queue Items ──
            $(document).on('change', '#selectAllQueueCheck', function() {
                var isChecked = $(this).is(':checked');
                $('.queue-item-check').prop('checked', isChecked);
                refreshQueueSelection();
            });

            // ── Toggle Individual Queue Item ──
            $(document).on('change', '.queue-item-check', function() {
                refreshQueueSelection();
            });

            // ── Single Item Delete from Return Queue ──
            $(document).on('click', '.btn-delete-single-queue', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                var inv = $(this).data('invoice') || 'this item';

                if (!confirm("Are you sure you want to remove " + inv + " from return queue?")) return;

                var $btn = $(this);
                $btn.prop('disabled', true);

                $.ajax({
                    url: "{{ route('return.receive.delete.pending') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        ids: [id]
                    },
                    success: function(res) {
                        if (res.status) {
                            $('#queue-row-' + id).fadeOut(300, function() {
                                $(this).remove();
                                updateQueueState();
                            });
                            toastr.success(res.message || "Removed from return queue.");
                        } else {
                            $btn.prop('disabled', false);
                            toastr.error(res.message || "Error removing item.");
                        }
                    },
                    error: function() {
                        $btn.prop('disabled', false);
                        toastr.error("Failed to remove item from return queue.");
                    }
                });
            });

            // ── Multiple / Bulk Delete from Return Queue ──
            $('#btnDeleteSelectedQueue').on('click', function() {
                var checkedIds = $('.queue-item-check:checked').map(function() {
                    return $(this).val();
                }).get();

                if (!checkedIds.length) {
                    return toastr.warning("Please select at least 1 parcel to delete.");
                }

                if (!confirm("Are you sure you want to remove " + checkedIds.length + " selected parcel(s) from return queue?")) return;

                var $btn = $(this);
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Deleting...');

                $.ajax({
                    url: "{{ route('return.receive.delete.pending') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        ids: checkedIds
                    },
                    success: function(res) {
                        $btn.prop('disabled', false).html('<i class="ri-delete-bin-line me-1"></i> Delete Selected (<span id="selectedQueueCount">0</span>)');
                        if (res.status) {
                            checkedIds.forEach(function(id) {
                                $('#queue-row-' + id).remove();
                            });
                            updateQueueState();
                            toastr.success(res.message || "Selected items removed from queue.");
                        } else {
                            toastr.error(res.message || "Error deleting items.");
                        }
                    },
                    error: function() {
                        $btn.prop('disabled', false).html('<i class="ri-delete-bin-line me-1"></i> Delete Selected (<span id="selectedQueueCount">0</span>)');
                        toastr.error("Failed to delete selected items.");
                    }
                });
            });

            // ── Batch Sequential Execution ──
            $('#submitToReturn').on('click', function() {
                if (isProcessing) return;
                var rows = $('#returnQueueTable tbody tr');
                var totalSuccess = 0, totalFailed = 0, totalRows = rows.length;
                if (!totalRows) return;

                isProcessing = true;
                $(this).prop('disabled', true);

                function sendRow(index) {
                    if (index >= totalRows) {
                        isProcessing = false;
                        $('#submitToReturn').addClass('d-none').prop('disabled', false);
                        alert(`✅ Process Complete\nSuccess: ${totalSuccess}\nFailed: ${totalFailed}`);
                        // location.reload();
                        return;
                    }

                    var row = $(rows[index]);
                    var spinner = row.find('.spinner-border').removeClass('d-none');
                    var resultText = row.find('.result-text').text('Processing...').removeClass('text-danger text-success');

                    var raw = row.attr('data-items');
                    var items = [];
                    try { items = typeof raw === 'string' ? JSON.parse(raw) : (raw || []); } catch(e) {}

                    var selectedItems = items.filter(it => it.selected !== false).map(it => ({
                        sale_item_id: it.sale_item_id,
                        quantity: it.quantity || it.sold_qty,
                        is_restockable: (it.is_restockable !== undefined) ? it.is_restockable : 1
                    }));

                    var payload = {
                        sale_id: row.data('id'),
                        _token: "{{ csrf_token() }}",
                        is_restockable: 1,
                        items: selectedItems,
                        return_reason: row.data('return-reason') || 'Parcel Return',
                        refund_amount: row.data('refund-amount') || 0
                    };

                    $.post("{{ route('return.receive.send.row') }}", payload, function(res) {
                        spinner.addClass('d-none');
                        if (res.status) {
                            resultText.text('✅ ' + res.message).addClass('text-success');
                            totalSuccess++;
                        } else {
                            resultText.text('❌ ' + res.message).addClass('text-danger');
                            totalFailed++;
                        }
                        setTimeout(() => sendRow(index + 1), 600);
                    }).fail(function() {
                        spinner.addClass('d-none');
                        resultText.text('❌ Error').addClass('text-danger');
                        totalFailed++;
                        setTimeout(() => sendRow(index + 1), 600);
                    });
                }

                sendRow(0);
            });

            window.addEventListener('beforeunload', function(e) {
                if (isProcessing) {
                    e.preventDefault();
                    e.returnValue = "⚠️ Return receive process is running. Are you sure you want to leave?";
                }
            });
        });
    </script>
@endsection

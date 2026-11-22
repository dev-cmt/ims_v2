@extends('backEnd.layouts.master')
@section('title', 'Stock Control — Lot Priority')

@section('css')
    <link href="{{ asset('backEnd/assets/libs/select2/select2.min.css') }}" rel="stylesheet" />
@endsection

@section('body')
    <div class="row">
        <div class="col-12">
            <div class="card custom-card border-0 shadow-sm">

                {{-- Header --}}
                <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
                    <h6 class="fw-bold mb-0">
                        <i class="ri-stack-line me-1 text-primary"></i> Stock Control — Lot Priority
                    </h6>
                    <div class="d-flex gap-2">
                        <button id="savePriorityBtn" class="btn btn-sm btn-primary px-3 d-none" onclick="savePriority()">
                            <i class="ri-save-line me-1"></i> Save Priority
                        </button>
                        <a href="{{ route('purchase.index') }}" class="btn btn-sm btn-outline-danger px-2 py-1">
                            <i class="ri-arrow-left-s-line me-1"></i> Back
                        </a>
                    </div>
                </div>

                <div class="card-body p-3">
                    {{-- Search Filter Area --}}
                    <div class="row justify-content-center mb-3">
                        <div class="col-md-6 col-lg-5">
                            <div class="bg-light p-2 rounded border">
                                <label class="form-label fw-semibold text-dark mb-1 small" for="select_product">
                                    <i class="ri-search-2-line text-primary me-1"></i> Select Product
                                </label>
                                <select class="form-select select2" id="select_product">
                                    <option value="">— Select Product —</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Main Lot Section --}}
                    <div id="lot-section" class="d-none">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="mb-0 fw-bold text-dark small" id="selectedProductName"></h6>
                                <span class="badge bg-primary-subtle text-primary fw-medium py-1 px-2" id="totalLotsLabel"></span>
                                <span class="badge bg-success-subtle text-success fw-medium py-1 px-2" id="totalStockLabel"></span>
                            </div>
                            <small class="text-muted">
                                <i class="ri-drag-move-line me-1"></i> Drag rows to reorder (Pos 1 = Sell First)
                            </small>
                        </div>

                        {{-- Desktop Table View --}}
                        <div class="table-responsive rounded border d-none d-md-block">
                            <table class="table table-bordered table-hover align-middle mb-0" id="lotsTable">
                                <thead>
                                    <tr>
                                        <th class="text-center py-2" style="width: 35px;"></th>
                                        <th class="text-center py-2" style="width: 60px;">Pos</th>
                                        <th class="py-2">Lot / Voucher</th>
                                        <th class="py-2">Purchase Date</th>
                                        <th class="py-2">Variants & Stock (SKU)</th>
                                        <th class="text-center py-2" style="width: 120px;">Total Stock</th>
                                        <th class="text-center py-2" style="width: 110px;">Sell Order</th>
                                    </tr>
                                </thead>
                                <tbody id="lot-tbody"></tbody>
                            </table>
                        </div>

                        {{-- Mobile Card View --}}
                        <div id="lot-cards-mobile" class="d-block d-md-none"></div>

                        {{-- Empty State inside Section --}}
                        <div id="emptyState" class="text-center py-4 text-muted d-none border rounded bg-light">
                            <i class="ri-inbox-line fs-3 d-block text-secondary mb-1"></i>
                            <span class="small">No purchase lots found for this product.</span>
                        </div>
                    </div>

                    {{-- Intro Placeholder --}}
                    <div id="introPlaceholder" class="text-center py-5 text-muted border rounded bg-light">
                        <i class="ri-box-3-line fs-1 d-block text-secondary mb-2"></i>
                        <p class="mb-0 small fw-medium">Select a product from the dropdown above to manage its lot selling priority.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('backEnd/assets/libs/select2/select2.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
    <script>
        $(function() {
            const CSRF = $('meta[name="csrf-token"]').attr('content');
            const LOTS_URL = "{{ route('stock.control.lots') }}";
            const SAVE_URL = "{{ route('stock.control.save.priority') }}";

            let currentProductId = null;
            let isDirty = false;
            let sortables = [];
            let lotsRequest = null;
            let requestSequence = 0;

            function escapeHtml(text) {
                if (text === null || text === undefined) return '';
                return String(text)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            $('#select_product').select2({
                    placeholder: '— Select Product —',
                    allowClear: true,
                    width: '100%'
                })
                .on('change', function() {
                    currentProductId = $(this).val();
                    const requestId = ++requestSequence;
                    if (lotsRequest) {
                        lotsRequest.abort();
                        lotsRequest = null;
                    }
                    if (!currentProductId) return resetView();

                    $('#introPlaceholder').addClass('d-none');
                    $('#lot-section').removeClass('d-none');
                    $('#selectedProductName').text($(this).find('option:selected').text());
                    $('#totalLotsLabel').text('Loading…');
                    $('#totalStockLabel').text('');
                    $('#lot-tbody, #lot-cards-mobile').empty();
                    $('#emptyState').addClass('d-none');

                    lotsRequest = $.get(LOTS_URL, {
                        product_id: currentProductId
                    }, function(res) {
                        if (requestId !== requestSequence) return;
                        if (!res.success) return toastr.error(res.message || 'Failed to load lots.');
                        renderLots(res.lots, res.total_available_stock);
                    }).fail(function(xhr, status) {
                        if (status !== 'abort' && requestId === requestSequence) {
                            toastr.error(xhr.responseJSON?.message || 'Error loading lots.');
                        }
                    }).always(function() {
                        if (requestId === requestSequence) lotsRequest = null;
                    });
                });

            const getStockPill = qty => qty <= 0 ? 'bg-danger-subtle text-danger' : (qty <= 5 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success');
            const getPosBadge = pos => {
                if (pos === 1) return 'bg-warning text-white';
                if (pos === 2) return 'bg-primary text-white';
                if (pos === 3) return 'bg-success text-white';
                return 'bg-secondary-subtle text-body';
            };

            function renderVariantBadges(variants) {
                if (!variants || !variants.length) return '<span class="text-muted">—</span>';

                if (variants.length === 1 && !variants[0].variant_name) {
                    return `<span class="text-muted small font-monospace">${escapeHtml(variants[0].sku)}</span>`;
                }

                return `<div class="d-flex flex-wrap gap-1 flex-column">` +
                    variants.map(v => {
                        const label = v.variant_name ? escapeHtml(v.variant_name) : escapeHtml(v.sku);
                        const skuSub = v.variant_name ? `<span class="text-muted font-monospace ms-1" style="font-size: 0.7rem;">(${escapeHtml(v.sku)})</span>` : '';
                        return `
                        <div class="d-inline-flex justify-content-between align-items-center gap-1 px-1 py-0 bg-light border rounded" style="font-size: 0.75rem;">
                            <div>
                                <span class="fw-medium text-dark">${label}</span>
                                ${skuSub}
                            </div>
                            <span class="badge rounded-pill ms-1 ${getStockPill(v.available_qty)}" style="font-size: 0.65rem;">
                                ${v.available_qty}
                            </span>
                        </div>`;
                    }).join('') +
                `</div>`;
            }

            function renderMobileVariants(lot) {
                if (!lot.variants || !lot.variants.length) return '';
                if (lot.variants.length === 1 && !lot.variants[0].variant_name) {
                    return `
                        <div class="small text-muted d-flex gap-2 align-items-center flex-wrap mt-1">
                            <span>SKU: ${escapeHtml(lot.variants[0].sku)}</span>
                            <span class="badge rounded-pill fw-semibold px-2 py-1 ${getStockPill(lot.total_qty)}" style="font-size: 0.7rem;">${lot.total_qty} in stock</span>
                        </div>
                    `;
                }

                return `
                    <div class="w-100 mt-2 pt-1 border-top">
                        <div class="d-flex flex-column gap-1 mb-1">
                            ${lot.variants.map(v => `
                                <div class="d-flex align-items-center justify-content-between bg-light p-1 rounded small">
                                    <span>
                                        ${v.variant_name ? `<strong class="small">${escapeHtml(v.variant_name)}</strong> <span class="text-muted font-monospace" style="font-size: 0.7rem;">(${escapeHtml(v.sku)})</span>` : `<span class="font-monospace small">${escapeHtml(v.sku)}</span>`}
                                    </span>
                                    <span class="badge rounded-pill ${getStockPill(v.available_qty)}">${v.available_qty}</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-1 border-top small fw-bold">
                            <span>Available Stock:</span>
                            <span class="badge rounded-pill fw-semibold px-2 py-1 ${getStockPill(lot.total_qty)}">${lot.total_qty}</span>
                        </div>
                    </div>
                `;
            }

            function renderLots(lots, totalStock) {
                $('#totalLotsLabel').text(`${lots.length} lot${lots.length !== 1 ? 's' : ''}`);
                $('#totalStockLabel').text(`Stock: ${totalStock}`);

                if (!lots.length) {
                    $('#lot-tbody, #lot-cards-mobile').empty();
                    $('#emptyState').removeClass('d-none');
                    $('#savePriorityBtn').addClass('d-none');
                    return;
                }

                $('#emptyState').addClass('d-none');
                $('#savePriorityBtn').removeClass('d-none');

                // Render Desktop Rows
                $('#lot-tbody').html(lots.map((lot, i) => {
                    const pos = i + 1;
                    const itemIdsJson = JSON.stringify(lot.item_ids);
                    return `
                    <tr data-item-ids='${itemIdsJson}'>
                        <td class="text-center py-1"><span class="text-secondary" style="cursor: grab;"><i class="ri-drag-move-2-fill fs-6"></i></span></td>
                        <td class="text-center py-1">
                            <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center ${getPosBadge(pos)}" style="width: 22px; height: 22px; font-size: 0.7rem;">${pos}</span>
                        </td>
                        <td class="py-1">
                            <span class="fw-semibold small">${escapeHtml(lot.voucher_number)}</span>${pos === 1 ? '<span class="badge bg-warning text-white rounded-pill ms-1" style="font-size: 0.6rem;">Sell First</span>' : ''}
                        </td>
                        <td class="py-1 small">${escapeHtml(lot.purchase_date)}</td>
                        <td class="py-1">${renderVariantBadges(lot.variants)}</td>
                        <td class="text-center py-1">
                            <span class="badge rounded-pill fw-semibold px-2 py-1 ${getStockPill(lot.total_qty)}" style="font-size: 0.75rem;">${lot.total_qty}</span>
                            ${lot.variants.length > 1 ? `<div class="text-muted" style="font-size: 0.65rem;">(${lot.variants.length} variants)</div>` : ''}
                        </td>
                        <td class="text-center py-1">${pos === 1 ? '<span class="badge bg-warning-subtle text-warning fw-bold">Priority 1</span>' : `<span class="text-muted small">Priority ${pos}</span>`}</td>
                    </tr>`;
                }).join(''));

                // Render Mobile Cards
                $('#lot-cards-mobile').html(lots.map((lot, i) => {
                    const pos = i + 1;
                    const itemIdsJson = JSON.stringify(lot.item_ids);
                    return `
                    <div class="lot-card-mobile border-start border-3 border-primary rounded p-2 mb-2 bg-white border shadow-sm" style="cursor: grab;" data-item-ids='${itemIdsJson}'>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="text-secondary"><i class="ri-drag-move-2-fill fs-6"></i></span>
                            <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center ${getPosBadge(pos)}" style="width: 22px; height: 22px; font-size: 0.7rem;">${pos}</span>
                            <span class="fw-semibold small flex-grow-1">${escapeHtml(lot.voucher_number)}</span>${pos === 1 ? '<span class="badge bg-warning text-white rounded-pill ms-1" style="font-size: 0.6rem;">Sell First</span>' : ''}
                            <small class="text-muted" style="font-size: 0.7rem;">${escapeHtml(lot.purchase_date)}</small>
                        </div>
                        ${renderMobileVariants(lot)}
                    </div>`;
                }).join(''));

                initSortable();
                markClean();
            }

            function initSortable() {
                sortables.forEach(s => s.destroy());
                sortables = [];

                const opts = {
                    animation: 150,
                    handle: '.ri-drag-move-2-fill',
                    onEnd: event => {
                        const sourceId = event.from.id;
                        const targetId = sourceId === 'lot-tbody' ? 'lot-cards-mobile' : 'lot-tbody';
                        const order = Array.from(event.from.children).map(item => item.getAttribute('data-item-ids'));
                        const target = document.getElementById(targetId);

                        if (target) {
                            const targetItems = Array.from(target.children);
                            order.forEach(itemIds => {
                                const matchingItem = targetItems.find(item => item.getAttribute('data-item-ids') === itemIds);
                                if (matchingItem) target.appendChild(matchingItem);
                            });
                        }

                        refreshBadges();
                        markDirty();
                    }
                };

                const dt = document.getElementById('lot-tbody');
                const mb = document.getElementById('lot-cards-mobile');
                if (dt) sortables.push(new Sortable(dt, opts));
                if (mb) sortables.push(new Sortable(mb, opts));
            }

            function refreshBadges() {
                $('#lot-tbody tr, #lot-cards-mobile .lot-card-mobile').each(function() {
                    const isDesktop = $(this).is('tr');
                    const parent = isDesktop ? $(this).closest('tbody') : $(this).closest('#lot-cards-mobile');
                    const pos = parent.children().index(this) + 1;

                    $(this).find('.rounded-circle')
                        .attr('class', `badge rounded-circle d-inline-flex align-items-center justify-content-center ${getPosBadge(pos)}`)
                        .text(pos);

                    $(this).find('.badge.bg-warning.text-white.rounded-pill').remove();

                    if (pos === 1) {
                        $(this).find('.fw-semibold').after(
                            '<span class="badge bg-warning text-white rounded-pill ms-1" style="font-size: 0.6rem;">Sell First</span>');
                    }

                    if (isDesktop) {
                        $(this).find('td:last-child').html(pos === 1 ?
                            '<span class="badge bg-warning-subtle text-warning fw-bold">Priority 1</span>' :
                            `<span class="text-muted small">Priority ${pos}</span>`
                        );
                    }
                });
            }

            window.savePriority = function() {
                if (!currentProductId) return;

                const desktopListVisible = $('#lotsTable').closest('.table-responsive').is(':visible');
                const selector = desktopListVisible ? '#lot-tbody tr' : '#lot-cards-mobile .lot-card-mobile';
                const priorities = $(selector).map((i, el) => {
                    let itemIds = $(el).data('item-ids');
                    if (typeof itemIds === 'string') {
                        try { itemIds = JSON.parse(itemIds); } catch(e) { itemIds = [parseInt(itemIds)]; }
                    }
                    return {
                        item_ids: Array.isArray(itemIds) ? itemIds : [parseInt(itemIds)],
                        sell_priority: i + 1
                    };
                }).get();

                if (!priorities.length) return toastr.warning('No lots available to prioritize.');

                const $btn = $('#savePriorityBtn').prop('disabled', true).html('<i class="ri-loader-4-line me-1 spin"></i> Saving…');

                $.ajax({
                    url: SAVE_URL,
                    type: 'POST',
                    data: {
                        _token: CSRF,
                        product_id: parseInt(currentProductId),
                        priorities: priorities
                    },
                    success: function(res) {
                        if (res.success) {
                            toastr.success(res.message);
                            markClean();
                        } else {
                            toastr.error(res.message);
                        }
                    },
                    error: (xhr) => toastr.error(xhr.responseJSON?.message || 'Error saving priority.')
                }).always(() => $btn.prop('disabled', false).html('<i class="ri-save-line me-1"></i> Save Priority'));
            };

            function markDirty() {
                isDirty = true;
                $('#savePriorityBtn').addClass('shadow');
            }

            function markClean() {
                isDirty = false;
                $('#savePriorityBtn').removeClass('shadow');
            }

            function resetView() {
                currentProductId = null;
                markClean();
                $('#lot-section').addClass('d-none');
                $('#introPlaceholder').removeClass('d-none');
                $('#savePriorityBtn').addClass('d-none');
                sortables.forEach(s => s.destroy());
            }

        });
    </script>
@endsection

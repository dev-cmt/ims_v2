<form id="edit_incomplete_order_form" action="{{ route('incomplete.order.update') }}" method="POST">
    @csrf
    <input type="hidden" name="id" value="{{ $order->id }}">

    <div class="modal-header bg-light">
        <h5 class="modal-title font-weight-bold">Edit Incomplete Order #{{ $order->id }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
    </div>

    <div class="modal-body">
        <div class="row">
            {{-- Customer Information --}}
            <div class="col-md-12 mb-3">
                <div class="card p-2 border">
                    <h6 class="fw-bold text-primary mb-2">Customer Details</h6>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Customer Name</label>
                            <input type="text" name="customer_name" class="form-control form-control-sm" value="{{ $order->customer_name }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Customer Phone</label>
                            <input type="text" name="customer_phone" class="form-control form-control-sm" value="{{ $order->customer_phone }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Customer Address</label>
                            <input type="text" name="customer_address" class="form-control form-control-sm" value="{{ $order->customer_address }}">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Products & Variants Section --}}
            <div class="col-md-12 mb-3">
                <div class="card p-2 border">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-primary mb-0">Products & Variants</h6>
                        <div class="d-flex gap-2" style="max-width: 320px;">
                            <select id="modal_add_product_select" class="form-select form-select-sm">
                                <option value="">-- Select & Add Product --</option>
                                @foreach($allProducts as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table">
                                <tr>
                                    <th>Product & Variant</th>
                                    <th style="width: 100px;">Qty</th>
                                    <th style="width: 120px;">Price</th>
                                    <th class="text-end" style="width: 120px;">Total</th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="modal_product_tbody">
                                @forelse($items as $item)
                                    @include('backEnd.incomplete-orders.product_row', ['item' => $item])
                                @empty
                                    <tr id="empty_product_row">
                                        <td colspan="5" class="text-center text-danger">No products in this order.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Calculation & Notes --}}
            <div class="col-md-12">
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label small fw-bold">Note</label>
                        <textarea name="note" class="form-control form-control-sm" rows="5" placeholder="Order Note...">{{ $order->note }}</textarea>
                    </div>

                    <div class="col-md-6 mb-2">
                        <div class="card p-2 bg-light border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">Sub Total:</span>
                                <input type="number" step="0.01" id="modal_subtotal" name="subtotal" class="form-control form-control-sm text-end fw-bold bg-white" value="{{ number_format($order->subtotal ?? 0, 2, '.', '') }}" readonly style="width: 140px;">
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">Delivery Cost:</span>
                                <input type="number" step="0.01" id="modal_shipping_cost" name="shipping_cost" class="form-control form-control-sm text-end calc-field" value="{{ number_format($order->shipping_cost ?? 0, 2, '.', '') }}" style="width: 140px;">
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold">Discount:</span>
                                <input type="number" step="0.01" id="modal_discount" name="discount" class="form-control form-control-sm text-end calc-field" value="{{ number_format($order->discount ?? 0, 2, '.', '') }}" style="width: 140px;">
                            </div>
                            <hr class="my-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-success fs-6">Grand Total:</span>
                                <input type="number" step="0.01" id="modal_grand_total" name="total" class="form-control form-control-sm text-end fw-bold text-success bg-white fs-6" value="{{ number_format($order->total ?? 0, 2, '.', '') }}" readonly style="width: 140px;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary" id="btn_save_edit_order">
            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            Update Order
        </button>
    </div>
</form>

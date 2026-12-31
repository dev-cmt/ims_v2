@extends('backEnd.layouts.master')
@section('title')
    Create Sale
@endsection

@section('css')
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
    <style>
        .pathao_block {
            display: none;
        }
        .sale-combo-header { display: flex; align-items: center; gap: .5rem; }
        .sale-combo-image { width: 54px; height: 54px; object-fit: cover; border: 1px solid #e5e7eb; border-radius: .5rem; }
        .sale-combo-list { display: grid; gap: .5rem; margin-top: .75rem; }
        .sale-combo-item { display: flex; align-items: flex-start; gap: .75rem; padding: .5rem .65rem; border: 1px solid #d7e2f0; border-radius: .5rem; }
        .sale-combo-item-details { flex: 1; min-width: 0; }
        .sale-combo-item-title { display: flex; align-items: center; gap: .5rem; padding-bottom: .4rem; border-bottom: 1px solid #e5edf6; }
        .sale-combo-attribute { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-top: .45rem; }
        .sale-combo-options { display: flex; flex-wrap: wrap; gap: .35rem; }
        .sale-combo-options .btn { margin: 0; }
        .sale-combo-qty { width: 70px; flex: 0 0 70px; }
    </style>
@endsection
@php
    $stores = $data['stores'] ?? [];
    $products = $data['products'] ?? [];
    $couriers = $data['couriers'] ?? [];
    $employees = $data['employees'] ?? [];
    $wholesale_customers = $data['wholesale_customers'] ?? [];

    $sources = [
        'direct',
        'whatsapp',
        'page',
        'call',
        'instagram',
        'office sale',
    ];

    $role = \Illuminate\Support\Facades\Auth::guard('web')->user();
@endphp
@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Create Sale
            </div>
            <div class="prism-toggle">
                <a href="{{ route('sale.index') }}" type="button" class="btn btn-sm btn-danger"><i class="ti ti-chevron-left"></i>Back</a>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('sale.store') }}" id="add_form" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="is_wholesale" id="is_wholesale_input" value="0">
                <div class="row">
                    <div class="col-md-7 col-12">
                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt d-flex justify-content-between align-items-center">
                                <b>Product &amp; Summary</b>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="form-check form-switch mb-0" for="wholesale_toggle">
                                        <input class="form-check-input" type="checkbox" id="wholesale_toggle" role="switch">
                                        <span class="form-check-label fw-semibold text-warning"><i class="ti ti-building-store me-1"></i>Wholesale Sale</span>
                                    </label>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <select id="product-select" class="form-select select2">
                                        <option value="">--Select Product--</option>
                                        @foreach($products as $product)
                                            @php
                                                $isComboOption = ($product->get_combo_products && $product->get_combo_products->isNotEmpty()) || !empty($product->combo_products);
                                                $comboHasVarOption = $isComboOption && $product->get_combo_products->contains(fn($c) => $c->product && (!empty($c->product->has_variant) || $c->product->get_product_attributes->isNotEmpty()));
                                            @endphp
                                            <option value="{{$product->id}}">{{$product->name}}{{ $isComboOption ? ($comboHasVarOption ? ' [Combo - Variant]' : ' [Combo]') : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="table-responsive mb-md-3 mb-2">
                                    <table class="table table-bordered">
                                        <thead>
                                        <tr>
                                            <th>Product(s)</th>
                                            <th>Qty</th>
                                            <th>U. Price</th>
                                            <th>Amount</th>
                                            <th width="1%"></th>
                                        </tr>
                                        </thead>
                                        <tbody id="product-put">
                                            <tr class="no-product">
                                                <td colspan="5" class="text-danger text-center">No Product Selected</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 col-7">
                                        {{--<div class="card">
                                            <div class="card-body">
                                                <label class="form-label">Shipping Methods</label>
                                                @foreach($shipping_methods as $key => $shipping_method)
                                                    <div class="mb-1">
                                                        <input type="radio" name="shipping_method" class="shipping_method" id="shipping_method{{$key}}"
                                                               value="{{$shipping_method->id}}"
                                                               {{$shipping_method->id == $sale->shipping_method?"checked":($key==0??"checked")}} data-amount="{{$shipping_method->amount}}"
                                                               required>
                                                        <label class="mb-0" for="shipping_method{{$key}}">{{$shipping_method->type}}
                                                            - {{$currency_sign}} {{$shipping_method->amount}}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>--}}
                                    </div>
                                    <div class="col-md-6 col-5">
                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end">
                                                <label class="col-form-label" for="">Sub Total</label>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="number" class="form-control bg-light" name="sub_total" id="sub_total" value="" readonly required>
                                            </div>
                                        </div>
                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end">
                                                <label class="col-form-label" for="">Delivery Cost</label>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="number" class="form-control auto-select-number" name="shipping_cost" id="shipping_cost" value="0">
                                            </div>
                                        </div>
                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end">
                                                <label class="col-form-label" for="">Discount</label>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="number" class="form-control auto-select-number" name="discount" id="discount"
                                                       value="0">
                                            </div>
                                        </div>
                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end">
                                                <label class="col-form-label" for="">Grand Total</label>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="number" class="form-control bg-light" name="total" id="grand_total" readonly required
                                                       value="">
                                            </div>
                                        </div>
                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end">
                                                <label class="col-form-label" for="">Paid</label>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="number" class="form-control" name="paid" id="paid"
                                                       value="0">
                                            </div>
                                        </div>
                                        <div class="row mb-1">
                                            <div class="col-md-7 text-end">
                                                <label class="col-form-label" for="">Due</label>
                                            </div>
                                            <div class="col-md-5">
                                                <input type="number" class="form-control bg-light" name="due" id="due" readonly=""
                                                       value="">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt">
                                <b>Notes</b>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col">
                                        <label class="form-label text-blue" for="customer_note">Customer Note</label>
                                        <textarea name="customer_note" id="customer_note" class="form-control"></textarea>
                                    </div>
                                    <div class="col">
                                        <label class="form-label text-purple" for="staff_note">Staff Note</label>
                                        <textarea name="staff_note" id="staff_note" class="form-control"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5 col-12">
                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt">
                                <b>Order & Customer Info</b>
                            </div>
                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col">
                                        <label for="store" class="form-label">Store <span class="fw-bold text-danger">*</span></label>
                                        <select name="store" id="store" class="form-select" required>
                                            <option value="">--Select Store--</option>
                                            @foreach($stores as $store_id => $store_name)
                                                <option value="{{$store_id}}">{{$store_name}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col">
                                        <label for="source" class="form-label">Source <span class="fw-bold text-danger">*</span></label>
                                        <select name="source" id="source" class="form-select" required>
                                            <option value="">--Select Source--</option>
                                            @foreach($sources as $source)
                                                <option value="{{$source}}" {{$source=='direct'?"disabled":""}}>{{ucfirst($source)}}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @if($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3)
                                        <div class="col">
                                            <label for="user_id" class="form-label">Users <span class="fw-bold text-danger">*</span></label>
                                            <select name="user_id" id="user_id" class="form-select" required>
                                                <option value="">--Select Users--</option>
                                                @foreach($employees as $employee)
                                                    <option value="{{$employee->id}}">{{ucfirst($employee->name)}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>


                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label required" for="price">Order Date <span class="fw-bold text-danger">*</span></label>
                                        <input type="text" class="form-control" name="order_date" id="order_date" autocomplete="off"
                                               value="{{date('d-m-Y',strtotime(\Carbon\Carbon::today()))??null}}" required>
                                    </div>

                                    <div class="col">
                                        <label class="form-label" for="price">Invoice Number <span class="text-muted">(optional)</span></label>
                                        <input type="text" class="form-control" name="custom_invoice_no" value="">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    {{-- Wholesale Customer Dropdown (hidden by default) --}}
                                    <div id="wholesale_customer_block" class="mb-3" style="display:none;">
                                        <label class="form-label text-warning fw-bold"><i class="ti ti-building-store me-1"></i>Select Wholesale Customer</label>
                                        <select id="wholesale_customer_select" class="form-select select2">
                                            <option value="">-- Select Wholesale Customer --</option>
                                            @foreach($wholesale_customers as $wc)
                                                <option value="{{ $wc->id }}"
                                                    data-name="{{ $wc->name }}"
                                                    data-email="{{ $wc->email }}"
                                                    data-phone="{{ $wc->phone }}"
                                                    data-address="{{ $wc->address }}"
                                                    data-trade="{{ $wc->trade_license }}">
                                                    {{ $wc->name }} &mdash; {{ $wc->phone }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col">
                                        <label class="form-label required" for="name">Customer Name <span class="fw-bold text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name" id="name" autocomplete="off" value="" required>
                                    </div>

                                    <div class="col">
                                        <label class="form-label required" for="phone">Customer Phone <span class="fw-bold text-danger">*</span></label>
                                        <input type="text" class="form-control" name="phone" id="phone" value="" required>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col">
                                        <label class="form-label required" for="address">Customer Address <span class="fw-bold text-danger">*</span></label>
                                        <textarea name="address" id="address" class="form-control" required></textarea>
                                    </div>
                                </div>

                                {{-- Wholesale-only fields --}}
                                <div id="wholesale_extra_fields" style="display:none;">
                                    <div class="row mb-3">
                                        <div class="col">
                                            <label class="form-label" for="ws_email">Customer Email</label>
                                            <input type="email" class="form-control" name="email" id="ws_email" value="" placeholder="customer@email.com">
                                        </div>
                                        <div class="col">
                                            <label class="form-label" for="ws_trade_license">Trade License No.</label>
                                            <input type="text" class="form-control" name="trade_license" id="ws_trade_license" value="" placeholder="Trade License #">
                                        </div>
                                    </div>
                                </div>
                                {{--<div class="row mb-3">
                                    <div class="col-md-6 col-12">
                                        <label class="form-label required" for="district">District</label>
                                        <select class="form-select" name="district" id="district" required>
                                            <option value="">--Select District--</option>
                                            @foreach($data['districts'] as $district)
                                                <option value="{{$district->name}}" {{$sale->district == $district->name ? "selected":""}}>{{$district->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>--}}
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header bg-blue-lt">
                                <b>Actions</b>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col mb-3">
                                        <label class="form-label" for="courier_id">Courier</label>
                                        <select name="courier_id" id="courier_id" class="form-select">
                                            <option value="">Select Courier</option>
                                            @foreach($couriers as $courier)
                                                <option value="{{$courier->id}}">{{$courier->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="pathao_block">
                                        <div class="row">
                                            <div class="col mb-3">
                                                <label class="form-label" for="city_id">City</label>
                                                <select name="city_id" class="form-select city_id select2" disabled></select>
                                            </div>

                                            <div class="col mb-3">
                                                <label class="form-label" for="city_id">Zone</label>
                                                <select name="zone_id" class="form-select zone_id select2" disabled></select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label" for="status">Order Status</label>
                                        <select name="status" id="status" class="form-select">
                                            <option value="0">Pending</option>
                                            <option value="1">Confirmed</option>
                                            <option value="2">Hold</option>
                                            {{--<option value="3">Canceled</option>--}}
                                            <option value="4">Print</option>
                                            <option value="5">Stockout</option>
                                            <option value="6">Packaged</option>
                                            <option value="7">Courier Entry</option>
                                            <option value="8">On Delivery</option>
                                            <option value="9">Delivered</option>
                                            <option value="10">Partial Delivered</option>
                                            <option value="11">Return</option>
                                            <option value="12">Return Received</option>
                                            <option value="13">Exchange</option>
                                        </select>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label" for="is_paid">Payment Status</label>
                                        <select name="is_paid" id="is_paid" class="form-select">
                                            <option value="0">Unpaid</option>
                                            <option value="1">Paid</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <button type="submit" id="submit-btn" class="btn btn-success w-100" disabled>Save</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>
    <script>
        $('.select2').select2();

        // ── Wholesale state ──────────────────────────────────────────────
        let isWholesale = false;

        function calcSubTotal() {
            let result = 0;
            $('.total_price').each(function () {
                result += parseFloat($(this).text()) || 0;
            });
            $('#sub_total').val(result.toFixed(2));
        }

        function finalCalc() {
            calcSubTotal();
            let shipping = parseFloat($('#shipping_cost').val()) || 0;
            let discount = parseFloat($('#discount').val()) || 0;
            let sub = parseFloat($('#sub_total').val()) || 0;
            let paid = parseFloat($('#paid').val()) || 0;
            let total = (sub + shipping) - discount;
            $('#grand_total').val(total.toFixed(2));
            $('#due').val((total - paid).toFixed(2));
        }

        function checkProductRows() {
            let rowCount = $('#product-put .total_price').length;
            if (rowCount > 0) {
                $('#submit-btn').prop('disabled', false).removeClass('btn-secondary').addClass('btn-success');
            } else {
                $('#submit-btn').prop('disabled', true).removeClass('btn-success').addClass('btn-secondary');
            }
        }

        // ── Reload all product rows using current wholesale state ─────────
        function reloadProductRows() {
            let rows = [];
            $('#product-put tr[data-product-id]').each(function () {
                rows.push({
                    id: $(this).data('product-id'),
                    qty: $(this).find('.qty').val() || 1,
                });
            });
            $('#product-put').empty();
            $('.no-product').show();

            if (rows.length === 0) { finalCalc(); checkProductRows(); return; }

            let loaded = 0;
            rows.forEach(function (r) {
                $.ajax({
                    url: '{{ route('sale.ajax.get.products') }}',
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", id: r.id, is_wholesale: isWholesale ? 1 : 0 },
                    success: function (html) {
                        $('.no-product').hide();
                        let $newRow = $(html);
                        // Restore qty
                        $newRow.find('.qty').val(r.qty);
                        $newRow.find('.sale-combo-qty input').val(r.qty);
                        let price = parseFloat($newRow.find('.price').val()) || 0;
                        $newRow.find('.total_price').text((price * r.qty).toFixed(2));
                        $('#product-put').append($newRow);
                        loaded++;
                        if (loaded === rows.length) { finalCalc(); checkProductRows(); }
                    }
                });
            });
        }

        $(document).ready(function () {
            checkProductRows();

            // ── Wholesale Toggle ──────────────────────────────────────────
            $('#wholesale_toggle').on('change', function () {
                isWholesale = $(this).is(':checked');
                $('#is_wholesale_input').val(isWholesale ? 1 : 0);

                if (isWholesale) {
                    $('#wholesale_customer_block').slideDown(200);
                    $('#wholesale_extra_fields').slideDown(200);
                    // Re-init select2 after show
                    setTimeout(function() {
                        $('#wholesale_customer_select').select2();
                    }, 250);
                } else {
                    $('#wholesale_customer_block').slideUp(200);
                    $('#wholesale_extra_fields').slideUp(200);
                    // Clear wholesale customer fields
                    $('#wholesale_customer_select').val('').trigger('change');
                    $('#ws_email').val('');
                    $('#ws_trade_license').val('');
                }

                // Reload product rows with correct pricing
                reloadProductRows();
            });

            // ── Wholesale Customer Selection ──────────────────────────────
            $(document).on('change', '#wholesale_customer_select', function () {
                let opt = $(this).find('option:selected');
                if (!opt.val()) return;
                $('#name').val(opt.data('name'));
                $('#phone').val(opt.data('phone'));
                $('#address').val(opt.data('address'));
                $('#ws_email').val(opt.data('email'));
                $('#ws_trade_license').val(opt.data('trade'));
            });

            // ── Remove Product Row ────────────────────────────────────────
            $(document).on('click', '.remove_btn', function () {
                $(this).closest('tr').remove();
                finalCalc();
                let hasProducts = $('.total_price').length > 0;
                $('.no-product').toggle(!hasProducts);
                checkProductRows();
            });

            // ── Unit Price Change (Wholesale editable) ───────────────────
            $(document).on('input keyup change', '.unit_price_input', function () {
                let row = $(this).closest('tr');
                let price = parseFloat($(this).val()) || 0;
                let qty = parseInt(row.find('.qty').val()) || 0;
                row.find('.total_price').text((price * qty).toFixed(2));
                finalCalc();
            });

            // ── Qty Change: validate min wholesale qty ───────────────────
            $(document).on('input keyup change', '.qty', function () {
                let row = $(this).closest('tr');
                let price = parseFloat(row.find('.price').val()) || parseFloat(row.find('.unit_price_text').text()) || parseFloat(row.find('.unit_price').text()) || 0;
                let qty = parseInt($(this).val()) || 0;

                // Wholesale qty validation
                if (isWholesale) {
                    let minWsQty = parseInt(row.data('min-wholesale-qty')) || 1;
                    if (minWsQty > 1 && qty < minWsQty) {
                        toastr.options = { positionClass: 'toast-top-center', timeOut: 2500 };
                        toastr.warning('Min. wholesale qty for this product is ' + minWsQty);
                        $(this).val(minWsQty);
                        qty = minWsQty;
                    }
                }

                row.find('.total_price').text((price * qty).toFixed(2));
                finalCalc();
            });

            // ── Package Selection ─────────────────────────────────────────
            $(document).on('change', '.package-select', function () {
                const $select = $(this);
                const $row = $select.closest('tr');
                const productId = $select.data('product-id');
                const pkgId = $select.val();
                const qty = parseInt($row.find('.qty').val()) || 1;

                if (pkgId) {
                    let duplicate = false;
                    $('#product-put tr').not($row).each(function () {
                        const otherId = $(this).data('product-id');
                        const otherPkg = $(this).find('.package-select').val();
                        if (productId == otherId && pkgId == otherPkg) duplicate = true;
                    });
                    if (duplicate) {
                        toastr.options = { positionClass: 'toast-top-center', timeOut: 2000 };
                        toastr.error('This package already exists!');
                        $select.val('');
                        return;
                    }
                }

                const pkgPrice = parseFloat($select.find('option:selected').data('price')) || parseFloat($row.data('main-price')) || 0;
                $row.find('.price').val(pkgPrice.toFixed(2));
                $row.find('.unit_price_text').text(pkgPrice.toFixed(2));
                $row.find('.total_price').text((pkgPrice * qty).toFixed(2));
                finalCalc();
            });

            // ── Variant Selection ─────────────────────────────────────────
            $(document).on('change', '.attr_checkbox', function() {
                const $row = $(this).closest('tr');
                const productId = $(this).data('product-id');
                const qty = parseInt($row.find('.qty').val()) || 1;

                const selected = $row.find('.attr_checkbox:checked').map((i, el) => el.value).get().sort().join(',');

                let duplicate = false;
                $('#product-put tr').not($row).each(function() {
                    const otherId = $(this).data('product-id');
                    const otherAttr = $(this).find('.attr_checkbox:checked').map((i, el) => el.value).get().sort().join(',');
                    if (productId == otherId && selected === otherAttr) duplicate = true;
                });

                if (duplicate) {
                    toastr.options = { positionClass: 'toast-top-center', timeOut: 2000 };
                    toastr.error('This variant already exists!');
                    $(this).prop('checked', false);
                    $row.css('background-color', '#ff00000d');
                    finalCalc();
                    return;
                } else {
                    $row.css('background-color', '');
                }

                $.get("{{ route('sale.ajax.get.variant-details') }}", {
                    product_id: productId,
                    attribute_ids: selected.split(','),
                    is_wholesale: isWholesale ? 1 : 0
                }).done(function(price) {
                    if (price) {
                        const p = parseFloat(price) || 0;
                        $row.find('.price').val(p.toFixed(2));
                        $row.find('.unit_price_text').text(p.toFixed(2));
                        $row.find('.total_price').text((p * qty).toFixed(2));
                        finalCalc();
                    } else {
                        const mainPrice = isWholesale && $row.data('wholesale-price')
                            ? parseFloat($row.data('wholesale-price'))
                            : parseFloat($row.data('main-price')) || 0;
                        $row.find('.price').val(mainPrice.toFixed(2));
                        $row.find('.unit_price_text').text(mainPrice.toFixed(2));
                        $row.find('.total_price').text((mainPrice * qty).toFixed(2));
                        finalCalc();
                    }
                }).fail(function() {
                    const mainPrice = isWholesale && $row.data('wholesale-price')
                        ? parseFloat($row.data('wholesale-price'))
                        : parseFloat($row.data('main-price')) || 0;
                    $row.find('.price').val(mainPrice.toFixed(2));
                    $row.find('.unit_price_text').text(mainPrice.toFixed(2));
                    $row.find('.total_price').text((mainPrice * qty).toFixed(2));
                    finalCalc();
                });
            });

            $(document).on('input keyup change', '#shipping_cost, #discount, #paid', finalCalc);
            $(document).on('input change', '.qty', function () {
                $(this).closest('tr').find('.sale-combo-qty input').val(this.value);
            });

            $(document).on('click', '.shipping_method', function () {
                $('#shipping_cost').val($(this).data('amount'));
                finalCalc();
            });

            // ── Add Product Row ───────────────────────────────────────────
            $(document).on('change', '#product-select', function () {
                let productId = $(this).val();
                if (!productId) return;

                let exists = false;
                $('#product-put tr').each(function () {
                    let pid = $(this).data('product-id');
                    let hasVariant = $(this).data('has-variant');
                    let hasPackage = $(this).data('has-package');
                    let hasComboVariant = $(this).data('has-combo-variant');
                    if (pid == productId && hasVariant == 0 && hasPackage == 0 && hasComboVariant == 0) {
                        exists = true;
                        return false;
                    }
                });
                if (exists) {
                    toastr.options = { positionClass: 'toast-top-center', timeOut: 2000 };
                    toastr.error('This product already exists!');
                    $(this).val('').trigger('change');
                    return;
                }
                $.ajax({
                    url: '{{ route('sale.ajax.get.products') }}',
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}", id: productId, is_wholesale: isWholesale ? 1 : 0 },
                    success: function (data) {
                        $('.no-product').hide();
                        $('#product-put').append(data);
                        $('#product-select').val('').trigger('change');
                        finalCalc();
                        checkProductRows();
                    }
                });
            });
        });

    </script>

    <script>
        $(document).ready(function () {
            function pathao_input_off() {
                $('.pathao_block').find('.city_id').prop('disabled', true);
                $('.pathao_block').find('.zone_id').prop('disabled', true);
            }

            function pathao_input_on() {
                $('.pathao_block').find('.city_id').prop('disabled', false);
                $('.pathao_block').find('.zone_id').prop('disabled', false);
            }

            //get courier cities
            $(document).on('change', '#courier_id', function () {
                $(".city_id").empty();
                $(".city_id").append('<option>Loading...</option>');
                $(".zone_id").empty();
                $(".zone_id").append('<option value="">Select A Zone</option>');

                var that = $(this);
                var CSRF_TOKEN = `{{ csrf_token() }}`;
                $.ajax({
                    url: '{{ route('get.courier.cities') }}',
                    type: 'POST',
                    data: {
                        _token: CSRF_TOKEN,
                        courier_id: $(this).val()
                    },
                    success: function (data) {
                        if (that.val() == 1) {
                            $('.pathao_block').css('display', 'block');
                            pathao_input_on();
                        }else if (that.val() == 5) {
                            $('.pathao_block').css('display', 'block');
                            pathao_input_on();
                        } else {
                            $('.pathao_block').css('display', 'none');
                            pathao_input_off();
                        }

                        $(".city_id").empty();
                        $(".city_id").append('<option value="">Select A City</option>');
                        $.each(data, function (index, value) {
                            $(".pathao_block .city_id").append(new Option(value, index));
                        });
                    }
                });
            });

            //get courier cities
            $(document).on('change', '.city_id', function () {
                $(".zone_id").empty();
                $(".zone_id").append('<option>Loading...</option>');

                var that = $(this);
                var CSRF_TOKEN = `{{ csrf_token() }}`;
                $.ajax({
                    url: '{{ route('get.courier.zone') }}',
                    type: 'POST',
                    data: {
                        _token: CSRF_TOKEN,
                        courier_id: $('#courier_id').val(),
                        city_id: $(this).val()
                    },
                    success: function (data) {
                        $(".zone_id").empty();
                        $(".zone_id").append('<option value="">Select A Zone</option>');
                        $.each(data, function (index, value) {
                            $(".pathao_block .zone_id").append(new Option(value, index));
                        });
                    }
                });
            });
        });
    </script>

    <script>
        $('#store').change(function () {
            let storeId = $(this).val();

            $('#user_id').html('<option value="">Loading...</option>');

            $.ajax({
                url: "{{ route('get.store.users') }}",
                type: "GET",
                data: { store_id: storeId },
                success: function (data) {
                    $('#user_id').empty();
                    $('#user_id').append('<option value="">--Select Users--</option>');

                    $.each(data, function (key, user) {
                        $('#user_id').append('<option value="' + user.id + '">' + user.name + '</option>');
                    });
                }
            });
        });
    </script>

    <script>
        $(document).ready(function () {
            $('#is_paid').on('change', function(){
                let status = $(this).val();
                let total = parseFloat($('#grand_total').val());

                if(status == 1){ // Paid
                    $('#paid').val(total.toFixed(2));
                    $('#due').val('0.00');
                }else{ // Unpaid
                    $('#paid').val('0.00');
                    $('#due').val(total.toFixed(2));
                }
            })
        });
    </script>
@endsection


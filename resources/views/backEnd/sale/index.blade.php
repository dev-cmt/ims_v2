@extends('backEnd.layouts.master')
@section('title')
    Sale List
@endsection
@php
    $sales = $data['sales'] ?? [];
    $total_sales = $data['total_sales'] ?? [];
    $total_pending = $data['total_pending'] ?? [];
    $total_confirmed = $data['total_confirmed'] ?? [];
    $total_hold = $data['total_hold'] ?? [];
    $total_canceled = $data['total_canceled'] ?? [];
    $total_print = $data['total_print'] ?? [];
    $total_stockout = $data['total_stockout'] ?? [];
    $total_packaged = $data['total_packaged'] ?? [];
    $total_courier_entry = $data['total_courier_entry'] ?? [];
    $total_on_delivery = $data['total_on_delivery'] ?? [];
    $total_delivered = $data['total_delivered'] ?? [];
    $total_partial_delivered = $data['total_partial_delivered'] ?? [];
    $total_return = $data['total_return'] ?? [];
    $total_return_received = $data['total_return_received'] ?? [];
    $total_exchange = $data['total_exchange'] ?? [];
    $combo_attributes = $data['combo_attributes'] ?? collect();

    $sources = ['direct', 'incomplete', 'whatsapp', 'page', 'call', 'instagram', 'office sale'];

    $cancel_reasons = ['Number off', 'Did not received the call', 'Wrong order','Duplicate order',
        'Fake order',];

    $role = \Illuminate\Support\Facades\Auth::guard('web')->user();
@endphp

@section('css')
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/select2/select2.min.css') }}">
    <style>
        .custom-row {
            display: flex;
            gap: 8px;
        }

        .custom-row .block {
            flex: 100%;
        }

        .card-active {
            border: 1px solid #835adfe6 !important;
            box-shadow: 0px 0px 4px 1px #835adf1f !important;
            ;
        }

        .tooltip-inner {
            text-align: left;
            white-space: break-spaces;
        }

        .sale-list-combo-summary {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            margin-top: 0.35rem;
            padding-left: 0.65rem;
            border-left: 2px solid #f2c997;
            font-size: 0.74rem;
            line-height: 1.35;
        }

        .sale-list-combo-child {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            padding: 0.25rem 0.45rem;
            background: #fff8ef;
            border: 1px solid #f5dfc2;
            border-radius: 6px;
        }

        .sale-list-combo-title {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            color: #9a520b;
            font-weight: 500;
        }

        .sale-list-combo-title i {
            color: #c97318;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .sale-list-combo-name {
            min-width: 0;
            word-break: break-word;
        }

        .sale-list-combo-qty {
            margin-left: auto;
            padding: 0.05rem 0.38rem;
            background: #fce8cf;
            color: #9a520b;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .sale-list-combo-attributes {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            padding-left: 1.2rem;
        }

        .sale-list-combo-attr-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            padding: 0.08rem 0.4rem;
            background: #ffffff;
            border: 1px solid #eed2ae;
            border-radius: 4px;
            color: #a86419;
            font-size: 0.68rem;
        }

        .sale-list-combo-attr-chip strong {
            font-weight: 600;
            color: #8c4d0a;
        }

        .call-btn {
            display: inline-block;
            height: 22px;
            width: 22px;
            background: #00da00;
            border-radius: 50%;
            padding: 1px;
            text-align: center;
        }

        .call-btn svg {
            width: 13px;
            height: 13px;
            color: #fff;
        }

        .selected {
            background-color: #dff0d8 !important;
            /* Light green */
        }

        .selected:hover {
            background-color: #dff0d8 !important;
            /* Light green */
        }

        .checkbox_area {
            cursor: pointer;
        }

        .action_button_group {
            /*flex-wrap: wrap;*/
        }

        .action_button_group .form-control,
        .action_button_group .form-select {
            width: 15% !important;
        }

        .action_button_group .select2 {
            width: 20% !important;
            margin-right: 5px;
        }


        /* Container height */
        .select2-container--default .select2-selection--single {
            height: 28px !important;
            border-radius: 0.25rem !important;
        }

        /* Rendered text vertical alignment */
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px !important;
            border-radius: 0.25rem !important;
        }

        /* Arrow alignment */
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 28px !important;
        }
    </style>
@endsection
@section('body')
    <div class="row mt-2">
        <div class="col-12 d-flex justify-content-between">
            <div>
                <form action="" method="get" class="d-flex align-items-center action_button_group">
                    <input type="hidden" name="status" value="{{ request()->query('status') }}">
                    <input type="hidden" name="paginate" value="{{ request()->query('paginate') }}">

                    <input type="text" name="date_range" class="form-control form-control-sm me-1" required
                        id="date_range" value="{{ request()->query('date_range') ?? '' }}"
                        placeholder="Select Date or Date Range">

                    <select class="form-select form-select-sm me-1" name="courier" id="courier">
                        <option value="">--Courier--</option>
                        @foreach ($data['couriers'] as $courier_id => $courier_name)
                            <option value="{{ $courier_id }}"
                                {{ request()->query('courier') == $courier_id ? 'selected' : '' }}>
                                {{ $courier_name }}
                            </option>
                        @endforeach
                    </select>

                    <select class="form-select form-select-sm me-1" name="store" id="store">
                        <option value="">--Store--</option>
                        @foreach ($data['stores'] as $store_id => $store_name)
                            <option value="{{ $store_id }}"
                                {{ request()->query('store') == $store_id ? 'selected' : '' }}>
                                {{ $store_name }}
                            </option>
                        @endforeach
                    </select>

                    @if ($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3)
                        <select class="form-select form-select-sm me-1" name="user_id" id="user_id">
                            <option value="">--User--</option>
                            @foreach ($data['employees'] as $employee_id => $employee_name)
                                <option value="{{ $employee_id }}"
                                    {{ request()->query('user_id') == $employee_id ? 'selected' : '' }}>
                                    {{ $employee_name }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <select class="form-select form-select-sm me-1" name="source" id="source">
                        <option value="">--Source--</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source }}"
                                {{ request()->query('source') == $source ? 'selected' : '' }}>
                                {{ ucfirst($source) }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Multiple Product Select --}}
                    @php
                        $selectedProducts = request()->query('product_ids') ? explode(',', request()->query('product_ids')): [];
                    @endphp

                    <select id="product" class="form-select form-select-sm select2 me-1 d-none" multiple>
                        @foreach ($data['products'] as $product_id => $product)
                            <option value="{{ $product_id }}"
                                {{ in_array($product_id, $selectedProducts) ? 'selected' : '' }}>
                                {{ $product }}
                            </option>
                        @endforeach
                    </select>
                    {{-- Hidden input to store selected product IDs --}}
                    <input type="hidden" name="product_ids" id="product_ids" value="{{ request()->query('product_ids') ?? '' }}">

                    <button type="submit" class="btn btn-sm btn-success me-1">
                        <i class="ti ti-search"></i>
                    </button>
                    <a href="{{ route('sale.index') }}" class="btn btn-sm btn-dark">
                        <i class="ti ti-refresh"></i>
                    </a>
                </form>

            </div>
            <div style="width: 10%;display: flex;justify-content: end;align-items: center">
                <a href="{{ route('sale.create') }}" type="button" class="btn btn-sm btn-success-gradient">Add Sale</a>
            </div>
        </div>
    </div>
    <div class="custom-row">
        <div class="block">
            <a
                href="{{ route('sale.index', 'date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == null ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted">Total Sales</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_sales }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=0' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == '0' ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-warning">Pending</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_pending }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=1' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == 1 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-info">Confirmed</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_confirmed }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=2' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == 2 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-warning">Hold</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_hold }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="block">
            <a
                href="{{ route('sale.index', 'status=3' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == 3 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-dark">Canceled</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_canceled }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="block">
            <a
                href="{{ route('sale.index', 'status=4' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == 4 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-secondary">Print</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_print }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="block">
            <a
                href="{{ route('sale.index', 'status=5' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == 5 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-danger">Stockout</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_stockout }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="block">
            <a
                href="{{ route('sale.index', 'status=6' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-2 {{ request()->query('status') == 6 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-success">Packaged</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_packaged }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
    <div class="custom-row">
        <div class="block">
            <a
                href="{{ route('sale.index', 'status=7' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 7 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-purple">Courier Entry</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_courier_entry }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=8' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 8 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-teal">On Delivery</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_on_delivery }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=9' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 9 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-green">Delivered</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_delivered }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="block">
            <a
                href="{{ route('sale.index', 'status=10' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 10 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-info">Partial Delivered</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_partial_delivered }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=11' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 11 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-danger">Return</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_return }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=12' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 12 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-success">Return Received</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_return_received }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="block">
            <a
                href="{{ route('sale.index', 'status=13' . '&date_range=' . request()->query('date_range') . '&courier=' . request()->query('courier') . '&paginate=' . request()->query('paginate') . '&store=' . request()->query('store') . '&user_id=' . request()->query('user_id') . '&source=' . request()->query('source') . '&product_ids=' . request()->query('product_ids')) }}">
                <div class="card custom-card mb-0 mt-md-2 {{ request()->query('status') == 13 ? 'card-active' : '' }}">
                    <div class="card-body p-2">
                        <div class="d-flex flex-wrap align-items-top justify-content-between">
                            <div class="flex-fill">
                                <p class="mb-0 text-muted text-info">Exchange</p>
                                <div class="d-flex align-items-center">
                                    <span class="fs-5 fw-semibold">{{ $total_exchange }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="card custom-card">
        <div class="card-header py-2 justify-content-between">
            <div class="card-title">
                Sale List
            </div>
            <div class="d-flex align-items-center">
                <div style="margin-right: 5px">
                    Showing <b class="text-danger">{{ $data['sales']->count() }}</b> results
                </div>
                <form action="" method="get" id="paginate_form">
                    <input type="hidden" name="source" value="{{ request()->query('source') }}">
                    <input type="hidden" name="user_id" value="{{ request()->query('user_id') }}">
                    <input type="hidden" name="store" value="{{ request()->query('store') }}">
                    <input type="hidden" name="status" value="{{ request()->query('status') }}">
                    <input type="hidden" name="date_range" value="{{ request()->query('date_range') }}">
                    <input type="hidden" name="courier" value="{{ request()->query('courier') }}">
                    <input type="hidden" name="product" value="{{ request()->query('product') }}">
                    <input type="text" name="paginate" class="form-control form-control-sm" id="paginate"
                        value="{{ request()->query('paginate') ?? '25' }}" autocomplete="off" style="width: 60px">
                </form>
            </div>
        </div>
        <div class="card-body pt-0">
            <div class="row my-2">
                <div class="col-md-12 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-1">
                        <form action="{{ route('sale.bulk_status') }}" method="post" id="bulk_status_form">
                            @csrf
                            <input type="hidden" id="bulk_status_ids" class="bulk_status_ids" name="bulk_status_ids">
                            <select class="form-select form-select-sm" name="bulk_status" id="bulk_status">
                                <option value="">--Select Status--</option>
                                <option value="0">Pending</option>
                                <option value="1">Confirmed</option>
                                <option value="2">hold</option>
                                {{-- <option value="3">Canceled</option> --}}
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
                        </form>

                        @if ($role->role_id == 1 || $role->role_id == 2 || $role->role_id == 3)
                            <form action="{{ route('sale.bulk.assign') }}" method="post" id="bulk_assign_form">
                                @csrf
                                <input type="hidden" id="bulk_assign_ids" class="bulk_assign_ids"
                                    name="bulk_assign_ids">
                                <select class="form-select form-select-sm" name="bulk_assign" id="bulk_assign">
                                    <option value="">--User Assign--</option>
                                    @foreach ($data['employees'] as $employee_id => $employee_name)
                                        <option value="{{ $employee_id }}">{{ $employee_name }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif


                        <form action="{{ route('sale.courier.export') }}" method="post" id="courier_export_form">
                            @csrf
                            <input type="hidden" id="courier_export_ids" class="courier_export_ids"
                                name="courier_export_ids">
                            <select class="form-select form-select-sm" name="courier_export" id="courier_export">
                                <option value="">--Courier Export--</option>
                                <option value="1">Pathao</option>
                            </select>
                        </form>

                        <form action="{{ route('sale.bulk.courier') }}" method="post" id="bulk_courier_form">
                            @csrf
                            <input type="hidden" id="bulk_courier_ids" class="bulk_courier_ids" name="bulk_courier_ids">
                            <select class="form-select form-select-sm" name="bulk_courier" id="bulk_courier">
                                <option value="">--Bulk Courier--</option>
                                @foreach ($data['couriers'] as $courier_id => $courier_name)
                                    <option value="{{ $courier_id }}">{{ $courier_name }}</option>
                                @endforeach
                            </select>
                        </form>

                        <a href="javascript:void(0);" type="button" class="btn btn-sm btn-secondary"
                            id="send_to_courier">Send To Courier</a>
                        <a href="javascript:void(0);" type="button" class="btn btn-sm btn-primary"
                            id="bulk_print_btn">Bulk Print</a>
                        <a href="javascript:void(0);" type="button" class="btn btn-sm btn-warning"
                            id="checklist_print_btn">Checklist Print</a>
                        <a href="javascript:void(0);" type="button" class="btn btn-sm btn-info"
                            id="wholesale_print_btn">Wholesale Print</a>
                    </div>
                    <div class="d-flex align-items-center">
                        <form action="" method="get" class="d-flex align-items-center">
                            <input type="text" name="query" value="{{ request()->query('query') }}"
                                class="form-control form-control-sm me-1" placeholder="Search by Invoice ID, Phone">
                            <button type="submit" class="btn btn-sm btn-success me-1">
                                <i class="ti ti-search"></i>
                            </button>
                            <a href="{{ route('sale.index') }}" class="btn btn-sm btn-dark">
                                <i class="ti ti-refresh"></i>
                            </a>
                        </form>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table id="myTable" class="table table-bordered text-nowrap align-top" style="width:100%">
                    <thead>
                        <tr>
                            <th class="w-1 text-center"><input class="form-check-input m-0 align-top" type="checkbox"
                                    aria-label="Select all invoices" id="master">
                                <br>
                                SL
                            </th>
                            <th>
                                Store & <br> Invoice No
                            </th>
                            <th>Source & <br>Date</th>
                            <th class="text-wrap">Customer Info</th>
                            <th class="text-wrap">Activity</th>
                            <th class="text-wrap">Product(s)</th>
                            <th>Amount</th>
                            <th>Courier</th>
                            <th>Status</th>
                            <th class="text-wrap">Note(s)</th>
                            <th>User</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($i = 1)
                        @if (count($sales) > 0)
                            @foreach ($sales as $item)
                                <tr id="tr_{{ $item->id }}" class="{{isset($data['duplicate_phones'][$item->customer_phone])?"bg-danger-transparent":""}}">
                                    <td class="text-center checkbox_area">
                                        <input class="form-check-input m-0 align-middle sub_chk" type="checkbox"
                                            id="sub_chk{{ $item->id }}" data-id="{{ $item->id }}">
                                        <br>
                                        {{ $i++ }}
                                    </td>
                                    <td>
                                        <span
                                            class="badge {{ $item->get_store->color }}">{{ $item->get_store->name }}</span>
                                        <br>
                                        {{ $item->invoice_no }}
                                    </td>
                                    <td>
                                        @if ($item->source)
                                            @if ($item->source == 'direct')
                                                <span class="badge bg-outline-dark">{{ ucfirst($item->source) }}</span>
                                            @elseif($item->source == 'incomplete')
                                                <span class="badge bg-outline-primary">{{ ucfirst($item->source) }}</span>
                                            @elseif($item->source == 'whatsapp')
                                                <span class="badge bg-outline-success">{{ ucfirst($item->source) }}</span>
                                            @elseif($item->source == 'page')
                                                <span class="badge bg-outline-info">{{ ucfirst($item->source) }}</span>
                                            @elseif($item->source == 'call')
                                                <span class="badge bg-outline-warning">{{ ucfirst($item->source) }}</span>
                                            @elseif($item->source == 'instagram')
                                                <span class="badge bg-outline-primary">{{ ucfirst($item->source) }}</span>
                                            @elseif($item->source == 'office sale')
                                                <span class="badge bg-outline-secondary">{{ ucfirst($item->source) }}</span>
                                            @endif
                                            <br>
                                        @endif
                                        {{ date('d-m-Y', strtotime($item->created_at)) }}<br>
                                        <small>{{ date('h:i:s A', strtotime($item->created_at)) }}</small>
                                    </td>
                                    <td class="text-wrap">
                                        <b>Name: </b>{{$item->customer_name ?? ''}} <br>
                                        <b>Phone: </b>{{$item->customer_phone ?? ''}}
                                        <a class="call-btn" href="tel:{{$item->customer_phone ?? ''}}">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                class="icon icon-tabler icons-tabler-outline icon-tabler-phone">
                                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                <path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2" />
                                            </svg>
                                        </a><br>
                                        <b>Address: </b>{{$item->customer_address ?? ''}}
                                    </td>
                                    <!-- Customer Activity Button in Table -->
                                    <td>
                                        <?php
                                            $activity = json_decode($item->customer_activity);

                                            $total       = $activity->total ?? 0;
                                            $delivered   = $activity->total_delivered ?? 0;
                                            $returned    = $activity->total_returned ?? 0;

                                            $successRate = $total > 0 ? round(($delivered / $total) * 100) : 0;
                                            $cancelRate  = $total > 0 ? round(($returned / $total) * 100) : 0;

                                            $chartColor  = $successRate < 30 ? 'red' : ($successRate < 70 ? 'yellow' : 'green');
                                        ?>

                                        <a href="javascript:void(0)" class="customer_activity_btn"
                                            data-item_id="{{ $item->id }}"
                                            data-customer_phone="{{ $item->customer_phone }}"
                                            data-total="{{ $total }}"
                                            data-total_delivered="{{ $delivered }}"
                                            data-total_returned="{{ $returned }}"

                                            {{-- Pathao --}}
                                            data-pathao_delivered="{{ $activity->Pathao->delivered ?? 0 }}"
                                            data-pathao_returned="{{ $activity->Pathao->returned ?? 0 }}"

                                            {{-- Redx --}}
                                            data-redx_delivered="{{ $activity->Redx->delivered ?? 0 }}"
                                            data-redx_returned="{{ $activity->Redx->returned ?? 0 }}"

                                            {{-- Paperfly --}}
                                            data-paperfly_delivered="{{ $activity->Paperfly->delivered ?? 0 }}"
                                            data-paperfly_returned="{{ $activity->Paperfly->returned ?? 0 }}"

                                            {{-- SteadFast --}}
                                            data-steadfast_delivered="{{ $activity->SteadFast->delivered ?? 0 }}"
                                            data-steadfast_returned="{{ $activity->SteadFast->returned ?? 0 }}"

                                            data-update_route="{{route('fraud.check', $item->id)}}">

                                            <canvas class="successChart" data-order="{{$total}}" data-rate="{{ $successRate }}" data-cancel="{{$cancelRate}}" data-color="{{ $chartColor }}" width="50" height="50"></canvas>
                                        </a>
                                    </td>

                                    <td class="text-wrap">
                                        @if (count($item->sale_items) > 0)
                                            @foreach ($item->sale_items as $key => $product)
                                                @if ($product->get_product)
                                                   <?php
                                                        $comboParts = $product->combo_items;
                                                        if ($comboParts->isEmpty()) {
                                                            $comboParts = $product->get_product->get_combo_products;
                                                        }
                                                        $comboIds = $product->get_product->combo_products;
                                                        if (is_string($comboIds)) {
                                                            $comboIds = json_decode($comboIds, true) ?? [];
                                                        }
                                                        $isComboProduct = $comboParts->isNotEmpty() || !empty($comboIds);
                                                    ?>
                                                    @if ($product->is_exchange_product == 1)
                                                        <small class="badge bg-danger rounded-pill" style="padding: 0.15rem 0.25rem;">R</small>
                                                    @endif

                                                    <div class="d-flex gap-2 {{ $key == 0 ? 'mb-2' : '' }}">
                                                        <div>
                                                            <?php
                                                                $productImage = $product->get_product->thumbnail ?: $product->get_product->image;
                                                            ?>
                                                            <img class="show-img"
                                                                data-img="{{ $productImage ? asset($productImage) : asset('backEnd/assets/images/no_image.png') }}"
                                                                style="width: 50px;height: 50px;border-radius: 3px;cursor: pointer"
                                                                src="{{ $productImage ? asset($productImage) : asset('backEnd/assets/images/no_image.png') }}"
                                                                alt="" loading="lazy">
                                                        </div>
                                                        <div>
                                                            <span class="text-danger fw-bold">{{ $product->quantity }}</span>
                                                            x {{ $isComboProduct ? 'Combo Product' : $product->get_product->name }}
                                                            @if ($isComboProduct && $comboParts->isNotEmpty())
                                                                <div class="sale-list-combo-summary">
                                                                    @foreach ($comboParts as $comboPart)
                                                                        @if ($comboPart->product)
                                                                            <?php
                                                                                $comboAttributeIds = is_array($comboPart->attributes)
                                                                                    ? $comboPart->attributes
                                                                                    : (json_decode($comboPart->attributes ?? '[]', true) ?? []);
                                                                                $selectedComboAttributes = $combo_attributes
                                                                                    ->whereIn('id', is_array($comboAttributeIds) ? $comboAttributeIds : [])
                                                                                    ->groupBy(function ($attributeItem) {
                                                                                        return optional($attributeItem->attribute)->name ?? 'Attribute';
                                                                                    });
                                                                            ?>
                                                                            <div class="sale-list-combo-child">
                                                                                <div class="sale-list-combo-title">
                                                                                    <i class="ti ti-gift"></i>
                                                                                    <span class="sale-list-combo-name">{{ $comboPart->product->name }}</span>
                                                                                    <span class="sale-list-combo-qty">× {{ $comboPart->quantity ?? $product->quantity }}</span>
                                                                                </div>
                                                                                @if ($selectedComboAttributes->isNotEmpty())
                                                                                    <div class="sale-list-combo-attributes">
                                                                                        @foreach ($selectedComboAttributes as $attributeName => $items)
                                                                                            <span class="sale-list-combo-attr-chip">
                                                                                                <strong>{{ $attributeName }}:</strong> {{ $items->pluck('name')->implode(', ') }}
                                                                                            </span>
                                                                                        @endforeach
                                                                                    </div>
                                                                                @endif
                                                                            </div>
                                                                        @endif
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                            @if ($product->package)
                                                                <br><small class="badge bg-info-transparent text-info">Package: {{ $product->package->package_name }} ({{ (int) ($product->item_out ?: 1) }} pcs)</small>
                                                            @endif
                                                            @if (!empty($product->attributes))
                                                                <?php
                                                                    $ids = json_decode($product->attributes, true) ?? [];
                                                                    $items = \App\Models\AttributeItem::with('attribute')->whereIn('id', $ids)->get();
                                                                ?>

                                                                <br>
                                                                <span class="text-primary">
                                                                    @if($items->count())
                                                                        {{ $items->map(function($i) {
                                                                            return ($i->attribute ? $i->attribute->name : 'Not Found') . ': ' . $i->name;
                                                                        })->implode(', ') }}
                                                                    @else
                                                                        Not Found
                                                                    @endif
                                                                </span>
                                                            @endif


                                                        </div>
                                                    </div>
                                                @endif
                                            @endforeach
                                        @endif
                                        @if ($item->error_msg)
                                            <br>
                                            {!! $item->error_msg !!}
                                        @endif
                                    </td>
                                    <td>
                                        <b>T.</b> {{ number_format($item->sub_total, 2) }}<br>
                                        <b>Disc.</b> {{ number_format($item->discount, 2) }} <br>
                                        <b>D.C.</b> {{ number_format($item->shipping_cost, 2) }} <br>
                                        <b class="text-success">P.</b> {{ number_format($item->paid, 2) }} <br>
                                        <b class="text-danger">D.</b> {{ number_format($item->due, 2) }}
                                    </td>
                                    <td class="text-wrap">
                                        @if ($item->consignment_id)
                                            <span class="badge bg-secondary">{{ $item->consignment_id }}</span><br>
                                        @endif
                                        {{ $item->get_courier ? $item->get_courier->name : '---' }}
                                        @if ($item->consignment_id)
                                            @if ($item->courier_id == 1)
                                                <a href="https://merchant.pathao.com/tracking?consignment_id={{ $item->consignment_id }}&phone={{$item->customer_phone ?? ''}}"
                                                    target="_blank">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="icon icon-tabler icons-tabler-outline icon-tabler-external-link">
                                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                        <path
                                                            d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6" />
                                                        <path d="M11 13l9 -9" />
                                                        <path d="M15 4h5v5" />
                                                    </svg>
                                                </a>
                                            @elseif ($item->courier_id == 2)
                                                <a href="https://steadfast.com.bd/t/{{ $item->courier_tracking_code }}"
                                                    target="_blank">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="icon icon-tabler icons-tabler-outline icon-tabler-external-link">
                                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                        <path
                                                            d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6" />
                                                        <path d="M11 13l9 -9" />
                                                        <path d="M15 4h5v5" />
                                                    </svg>
                                                </a>
                                            @elseif ($item->courier_id == 4)
                                                <a href="https://7tonexpress.com/track/customerparcel?tracking_code={{ $item->consignment_id }}&phone={{ $item->customer_phone }}"
                                                    target="_blank">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="icon icon-tabler icons-tabler-outline icon-tabler-external-link">
                                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                        <path
                                                            d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6" />
                                                        <path d="M11 13l9 -9" />
                                                        <path d="M15 4h5v5" />
                                                    </svg>
                                                </a>
                                            @elseif ($item->courier_id == 5)
                                                <a href="https://merchant.carrybee.com/order-track/{{ $item->consignment_id }}"
                                                    target="_blank">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                                        class="icon icon-tabler icons-tabler-outline icon-tabler-external-link">
                                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                        <path
                                                            d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6" />
                                                        <path d="M11 13l9 -9" />
                                                        <path d="M15 4h5v5" />
                                                    </svg>
                                                </a>
                                            @endif
                                        @endif
                                        @if ($item->courier_api_response)
                                            <span data-toggle="tooltip" data-placement="top"
                                                title="{{ $item->courier_api_response }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                                    viewBox="0 0 24 24" fill="orange"
                                                    class="icon icon-tabler icons-tabler-filled icon-tabler-alert-circle">
                                                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                                    <path
                                                        d="M12 2c5.523 0 10 4.477 10 10a10 10 0 0 1 -19.995 .324l-.005 -.324l.004 -.28c.148 -5.393 4.566 -9.72 9.996 -9.72zm.01 13l-.127 .007a1 1 0 0 0 0 1.986l.117 .007l.127 -.007a1 1 0 0 0 0 -1.986l-.117 -.007zm-.01 -8a1 1 0 0 0 -.993 .883l-.007 .117v4l.007 .117a1 1 0 0 0 1.986 0l.007 -.117v-4l-.007 -.117a1 1 0 0 0 -.993 -.883z" />
                                                </svg>
                                            </span>
                                        @endif

                                        @if ($item->city_id)
                                            <br>
                                            <span><b>C: </b> {{ $item->get_courier_city() }}</span>
                                        @endif
                                        @if ($item->zone_id)
                                            <br>
                                            <span><b>Z: </b> {{ $item->get_courier_zone() }}</span>
                                        @endif

                                        @if ($item->courier_status)
                                            <br>
                                            <small style="color: #0d6efd">{{ $item->courier_status ?? '' }}</small>
                                        @endif
                                        @if ($item->courier_status_reason)
                                            <br>
                                            <small
                                                style="color:#eab000;font-style: italic">{{ $item->courier_status_reason ?? '' }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span
                                            class="badge status {{ $item->status == 0 ? 'btn-warning' : '' }} {{ $item->status == 1 ? 'btn-info' : '' }} {{ $item->status == 2 ? 'btn-warning' : '' }} {{ $item->status == 3 ? 'btn-dark' : '' }} {{ $item->status == 4 ? 'btn-secondary' : '' }} {{ $item->status == 5 ? 'btn-danger' : '' }} {{ $item->status == 6 ? 'btn-success' : '' }} {{ $item->status == 7 ? 'btn-purple' : '' }} {{ $item->status == 8 ? 'btn-teal' : '' }} {{ $item->status == 9 ? 'btn-success' : '' }} {{ $item->status == 10 ? 'btn-info' : '' }} {{ $item->status == 11 ? 'btn-danger' : '' }} {{ $item->status == 12 ? 'btn-success' : '' }} {{ $item->status == 13 ? 'btn-info' : '' }} dropdown-toggle"
                                            data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            @if ($item->status == 0)
                                                Pending
                                            @endif
                                            @if ($item->status == 1)
                                                Confirmed
                                            @endif
                                            @if ($item->status == 2)
                                                Hold
                                            @endif
                                            @if ($item->status == 3)
                                                Canceled
                                            @endif
                                            @if ($item->status == 4)
                                                Print
                                            @endif
                                            @if ($item->status == 5)
                                                Stock out
                                            @endif
                                            @if ($item->status == 6)
                                                Packaged
                                            @endif
                                            @if ($item->status == 7)
                                                Courier Entry
                                            @endif
                                            @if ($item->status == 8)
                                                On Delivery
                                            @endif
                                            @if ($item->status == 9)
                                                Delivered
                                            @endif
                                            @if ($item->status == 10)
                                                Partial Delivered
                                            @endif
                                            @if ($item->status == 11)
                                                Return
                                            @endif
                                            @if ($item->status == 12)
                                                Return Received
                                            @endif
                                            @if ($item->status == 13)
                                                Exchange
                                            @endif
                                        </span>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item {{ $item->status == 0 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 0]) }}">Pending</a>
                                            <a class="dropdown-item {{ $item->status == 1 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 1]) }}">Confirmed</a>
                                            <a class="dropdown-item {{ $item->status == 2 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 2]) }}">Hold</a>
                                            <a class="dropdown-item cancel_status {{ $item->status == 3 ? 'd-none' : '' }}"
                                                data-id="{{ $item->id }}" href="javascript:void(0)"
                                                type="button">Canceled</a>
                                            <a class="dropdown-item {{ $item->status == 4 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 4]) }}">Print</a>
                                            <a class="dropdown-item {{ $item->status == 5 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 5]) }}">Stock Out</a>
                                            <a class="dropdown-item {{ $item->status == 6 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 6]) }}">Packaged</a>
                                            <a class="dropdown-item {{ $item->status == 7 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 7]) }}">Courier Entry</a>
                                            <a class="dropdown-item {{ $item->status == 8 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 8]) }}">On Delivery</a>
                                            <a class="dropdown-item {{ $item->status == 9 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 9]) }}">Delivered</a>
                                            <a class="dropdown-item {{ $item->status == 10 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 10]) }}">Partial Delivered</a>
                                            <a class="dropdown-item {{ $item->status == 11 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 11]) }}">Return</a>
                                            <a class="dropdown-item {{ $item->status == 12 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 12]) }}">Return Received</a>
                                            <a class="dropdown-item {{ $item->status == 13 ? 'd-none' : '' }}"
                                                href="{{ route('sale.status', [$item->id, 13]) }}">Exchange</a>
                                        </div>
                                        @if ($item->is_paid == 1 || ($item->is_wholesale && (float) $item->due <= 0 && (float) $item->total > 0))
                                            <br><span class="badge status btn-success">Paid</span>
                                        @elseif ($item->is_wholesale && (float) $item->paid > 0 && (float) $item->due > 0)
                                            <br><span class="badge status btn-warning text-dark">Partial</span>
                                        @else
                                            <br><span class="badge status btn-danger">Unpaid</span>
                                        @endif
                                        @if ($item->payment_method)
                                            <br><small>~{{ $item->payment_method }}</small>
                                        @endif
                                        @if ($item->is_wholesale && (float) $item->due > 0)
                                            <br><button type="button" class="btn btn-sm btn-success mt-2 wholesale-payment-btn"
                                                data-id="{{ $item->id }}" data-url="{{ route('sale.wholesale.payment.details', $item->id) }}"
                                                data-submit-url="{{ route('sale.wholesale.payment.store', $item->id) }}">
                                                <i class="ti ti-cash"></i> Add Payment
                                            </button>
                                        @endif
                                        @if ($item->is_ai_agent == 1)
                                            <br><span class="badge bg-danger badge-sm">AI Agent</span>
                                        @endif
                                        @if ($item->status_reason)
                                            <br><small>~{{ $item->status_reason }}</small>
                                        @endif
                                    </td>
                                    <td class="text-wrap text-start">
                                        @if ($item->customer_note)
                                            <span class="badge bg-info-transparent fs-12 text-wrap text-start">{{ $item->customer_note }}</span>
                                        @endif
                                        @if ($item->staff_note)
                                            <br>
                                            <span
                                                class="badge bg-purple-transparent fs-12 text-wrap text-start">{{ $item->staff_note }}</span>
                                        @endif
                                    </td>
                                    <td class="text-wrap">
                                        {{ $item->get_user ? $item->get_user->name : '---' }}
                                    </td>
                                    <td>
                                        @if ($role->role_id == 1 || $role->role_id == 2)
                                            {{-- <a href="{{ route('sale.view', $item->id) }}" class="badge bg-primary w-100 mb-1"><i class="ti ti-eye"></i> View</a><br> --}}
                                            <a href="javascript:void(0)" class="badge bg-warning w-100 mb-1 show-transactions"
                                                data-id="{{ $item->id }}">
                                                <i class="ti ti-eye"></i> History
                                            </a><br>
                                        @endif
                                        <a href="javascript:void(0){{-- {{route('single.invoice.print',$item->id)}} --}}"
                                            class="badge bg-dark-gradient w-100 mb-1 print"
                                            data-id="{{ $item->id }}"><i class="ti ti-printer"></i> Print</a><br>
                                        <a href="{{ route('sale.edit', $item->id) }}" class="badge bg-info w-100 mb-1"><i class="ti ti-edit"></i> Edit</a> <br>
                                        @if ($role->role_id == 1)
                                            <a href="{{ route('sale.delete', $item->id) }}"
                                                onclick="return confirm('Are You Sure To Delete?')"
                                                class="badge bg-danger w-100"><i class="ti ti-trash"></i> Delete</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="10" class="text-danger text-center">No Data Available!</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            {{ $sales->links('backEnd.includes.paginate') }}
        </div>
    </div>

    <div class="modal modal-blur fade" id="show-img-modal" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    {{-- <h5 class="modal-title">Add Category</h5> --}}
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img width="100%" src="" id="show_prd_img" alt="">
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="cancel_status_modal" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel Reason</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('sale.cancel.reason.store') }}" method="post">
                        @csrf
                        <input type="hidden" name="id" id="sale_id">
                        @foreach ($cancel_reasons as $key => $reason)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="cancel_reason"
                                    id="cancel_reason_{{ $key }}" value="{{ $reason }}" required>
                                <label class="form-check-label"
                                    for="cancel_reason_{{ $key }}">{{ $reason }}</label>
                            </div>
                        @endforeach
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="cancel_reason"
                                id="cancel_reason_others" value="others_reason">
                            <label class="form-check-label" for="cancel_reason_others">Others</label>
                        </div>
                        <div class="mb-3 other_reason_area" style="display: none">
                            <textarea name="others" class="form-control" id="others" cols="30" rows="3"
                                placeholder="Type other cancel reason" required></textarea>
                        </div>
                        <input type="submit" value="Submit" class="btn btn-sm btn-success">
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Sale Transactions Modal -->
    <div class="modal fade" id="transactionsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fs-15"><i class="ti ti-history text-warning me-1"></i> Sale Activity History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div id="transaction-content" class="p-4 text-center">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="wholesalePaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti ti-cash me-1"></i> Pay Due / Partial Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="wholesalePaymentForm">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="wholesale-payment-url">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6"><div class="border rounded p-3 h-100"><div class="fw-semibold text-success mb-2">Customer Details</div><div id="wholesale-payment-customer"></div></div></div>
                            <div class="col-md-6"><div class="border rounded p-3 h-100"><div class="fw-semibold text-primary mb-2">Order Details</div><div id="wholesale-payment-order"></div></div></div>
                        </div>
                        <div class="mb-3">
                            <div class="fw-semibold mb-2">Previous Payment History</div>
                            <div class="table-responsive border rounded"><table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Method</th><th>Trx ID</th><th class="text-end">Amount</th></tr></thead><tbody id="wholesale-payment-history"></tbody></table></div>
                        </div>
                        <div class="alert alert-danger d-flex justify-content-between"><span>Current Due Amount:</span><strong id="wholesale-current-due"></strong></div>
                        <div class="mb-3"><label class="form-label">Payment Method <span class="text-danger">*</span></label><select class="form-select" name="payment_method_id" id="wholesale-payment-method" required></select><div class="text-danger small" data-error="payment_method_id"></div></div>
                        <div class="mb-3"><label class="form-label">Transaction / Memo Number (optional)</label><input class="form-control" name="transaction_id" placeholder="Enter transaction or reference number"></div>
                        <div class="mb-2 d-flex justify-content-between align-items-center"><label class="form-label mb-0">Paid Amount <span class="text-danger">*</span></label><button type="button" class="btn btn-sm btn-outline-success" id="wholesale-pay-full">Pay Full</button></div>
                        <input type="number" min="0.01" step="0.01" class="form-control" name="amount" id="wholesale-payment-amount" required>
                        <div class="text-danger small" data-error="amount"></div>
                        <div class="d-flex justify-content-between mt-3"><strong>Remaining Due:</strong><strong class="text-success" id="wholesale-remaining-due"></strong></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success" id="wholesale-payment-submit">Submit Payment</button></div>
                </form>
            </div>
        </div>
    </div>


    <!-- Customer Activity Modal -->
    <div class="modal fade" id="customer_activity_modal" tabindex="-1" aria-labelledby="customer_activity_modalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <a href="#" id="updateRouteLink" class="text-decoration-none">
                            <i class='bx bx-refresh me-2 fs-4'></i>
                        </a>
                        <h5 class="modal-title" id="customer_activity_modalTitle">Customer Activity</h5>
                    </div>

                    <!-- Bootstrap 5 Close Button -->
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-bordered text-center mb-0">
                            <thead>
                                <tr>
                                    <th>Courier</th>
                                    <th>Total</th>
                                    <th class="table-success">Delivered</th>
                                    <th class="table-danger">Returned</th>
                                    <th>Success Ratio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-center"><img src="{{asset('backEnd/assets/images/courier-logo/pathao.jpg')}}" alt="Pathao" style="height:32px"></td>
                                    <td id="pathao_total"></td>
                                    <td id="pathao_delivered" class="table-success"></td>
                                    <td id="pathao_returned" class="table-danger"></td>
                                    <td id="pathao_success_ratio"></td>
                                </tr>
                                <tr>
                                    <td class="text-center"><img src="{{asset('backEnd/assets/images/courier-logo/redx.jpg')}}" alt="RedX" style="height:32px"></td>
                                    <td id="redx_total"></td>
                                    <td id="redx_delivered" class="table-success"></td>
                                    <td id="redx_returned" class="table-danger"></td>
                                    <td id="redx_success_ratio"></td>
                                </tr>
                                <tr>
                                    <td class="text-center"><img src="{{asset('backEnd/assets/images/courier-logo/steadfast.jpg')}}" alt="Steadfast" style="height:32px"></td>
                                    <td id="steadfast_total"></td>
                                    <td id="steadfast_delivered" class="table-success"></td>
                                    <td id="steadfast_returned" class="table-danger"></td>
                                    <td id="steadfast_success_ratio"></td>
                                </tr>
                                <tr>
                                    <td class="text-center"><img src="{{asset('backEnd/assets/images/courier-logo/paperfly.jpg')}}" alt="Paperfly" style="height:32px"></td>
                                    <td id="paperfly_total"></td>
                                    <td id="paperfly_delivered" class="table-success"></td>
                                    <td id="paperfly_returned" class="table-danger"></td>
                                    <td id="paperfly_success_ratio"></td>
                                </tr>
                                <tr class="table-dark">
                                    <td>Total</td>
                                    <td id="total_parcel"></td>
                                    <td id="total_delivered" class="table-success"></td>
                                    <td id="total_returned" class="table-danger"></td>
                                    <td id="total_success_ratio"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>


@endsection

@section('js')
    <script src="{{ asset('backEnd/assets/libs/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('backEnd/assets/libs/select2/select2.min.js') }}"></script>
    <script>
        $(document).ready(function() {

            $('.select2').select2();
            $('#product').removeClass('d-none')

            flatpickr("#date_range", {
                mode: "range",
                dateFormat: "d-m-Y",
                //defaultDate: new Date()
            });

            $(document).on('click', '.show-img', function() {
                $('#show_prd_img').attr('src', $(this).data('img'));
                $('#show-img-modal').modal('show');
            });

            $(document).on('click', '#master', function(e) {
                if ($(this).is(':checked', true)) {
                    $(".sub_chk").prop('checked', true);
                } else {
                    $(".sub_chk").prop('checked', false);
                }
            });

            $('.print').on('click', function() {
                var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
                $.ajax({
                    url: '{{ route('single.invoice.print') }}',
                    type: 'POST',
                    data: {
                        _token: CSRF_TOKEN,
                        id: $(this).data('id')
                    },
                    success: function(data) {
                        newWin = window.open("");
                        newWin.document.write(data);
                        newWin.document.close();
                    }
                });
            });

            $(document).on('change', '#bulk_status', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                    $('#bulk_status').prop('selectedIndex', 0);
                } else {
                    if (confirm('Are Your Sure To Change The Status?') == true) {
                        $('.bulk_status_ids').val(allVals);
                        $('#bulk_status_form').submit();
                    }
                }
            });

            $(document).on('click', '#bulk_print_btn', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                } else {
                    var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
                    $.ajax({
                        url: '{{ route('bulk.invoice.print') }}',
                        type: 'POST',
                        data: {
                            _token: CSRF_TOKEN,
                            all_ids: allVals
                        },
                        success: function(data) {
                            newWin = window.open("");
                            newWin.document.write(data);
                            newWin.document.close();
                        }
                    });
                }
            });

            $(document).on('click', '#checklist_print_btn', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                } else {
                    var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
                    $.ajax({
                        url: '{{ route('bulk.checklist.print') }}',
                        type: 'POST',
                        data: {
                            _token: CSRF_TOKEN,
                            all_ids: allVals
                        },
                        success: function(data) {
                            newWin = window.open("");
                            newWin.document.write(data);
                            newWin.document.close();
                        }
                    });
                }
            });

            $(document).on('click', '#wholesale_print_btn', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                } else {
                    var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
                    $.ajax({
                        url: '{{ route('bulk.wholesale.print') }}',
                        type: 'POST',
                        data: {
                            _token: CSRF_TOKEN,
                            all_ids: allVals
                        },
                        success: function(data) {
                            newWin = window.open("");
                            newWin.document.write(data);
                            newWin.document.close();
                        }
                    });
                }
            });

            //paginate
            $('#paginate').on('blur', function() {
                $('#paginate_form').submit();
            });

            //send to courier
            $(document).on('click', '#send_to_courier', function(e) {
                e.preventDefault();

                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select at least one row.");
                }

                if (confirm("Are you sure you want to send the selected orders to the courier?")) {
                    var ids = allVals.join(',');
                    var url = "{{ route('sale-ids.send.to.courier') }}?sales_ids=" + ids;
                    window.location.href = url;
                }
            });

            //bulk user assign
            $(document).on('change', '#bulk_assign', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                    $('#bulk_assign').prop('selectedIndex', 0);
                } else {
                    if (confirm('Are Your Sure To Assign?') == true) {
                        $('.bulk_assign_ids').val(allVals);
                        $('#bulk_assign_form').submit();
                    }
                }
            });

            //if select cancel status then reason need to be added
            $(document).on('click', '.cancel_status', function(e) {
                $("#sale_id").val($(this).data('id'));
                $("#cancel_status_modal").modal('show');
            });

            $('input[name="cancel_reason"]').change(function() {
                if ($(this).val() === 'others_reason') {
                    $('.other_reason_area').show();
                    $('#others').prop('required', true);
                } else {
                    $('.other_reason_area').hide();
                    $('#others').prop('required', false);
                }
            });
        });

        $(document).ready(function() {
            $('#myTable tbody tr .checkbox_area').click(function(e) {
                // Prevent toggling if the actual checkbox is clicked
                if (!$(e.target).is('input[type="checkbox"]')) {
                    let checkbox = $(this).find('.sub_chk');
                    checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
                }
            });

            // Highlight row when checkbox is checked
            $('.sub_chk').on('change', function() {
                $(this).closest('tr').toggleClass('selected', $(this).is(':checked'));
            });

            // Select All functionality
            $('#master').on('change', function() {
                const isChecked = $(this).is(':checked');
                $('.sub_chk').prop('checked', isChecked).trigger('change');
            });


            //courier export
            $(document).on('change', '#courier_export', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                    $('#courier_export').prop('selectedIndex', 0);
                } else {
                    $('.courier_export_ids').val(allVals);
                    $('#courier_export_form').submit();
                }
            });

            //bulk courier select
            $(document).on('change', '#bulk_courier', function(e) {
                var allVals = [];
                $(".sub_chk:checked").each(function() {
                    allVals.push($(this).attr('data-id'));
                });

                if (allVals.length <= 0) {
                    alert("Please select row.");
                    $('#bulk_courier').prop('selectedIndex', 0);
                } else {
                    if (confirm('Are you sure to set courier for selected sales?') == true) {
                        $('.bulk_courier_ids').val(allVals);
                        $('#bulk_courier_form').submit();
                    } else {
                        $('#bulk_courier').prop('selectedIndex', 0);
                    }
                }
            });
        });
    </script>

    <script>
        $(document).ready(function() {
            $('#product').select2({
                placeholder: "Select product(s)"
            });

            // Update hidden input whenever selection changes
            $('#product').on('change', function() {
                const selected = $(this).val(); // array of selected product IDs
                $('#product_ids').val(selected ? selected.join(',') : '');
            });
        });
    </script>
    <script>
        let wholesaleCurrentDue = 0;
        const wholesaleCurrency = @json($currency ?? '৳');
        const wholesaleMoney = amount => wholesaleCurrency + ' ' + Number(amount || 0).toLocaleString('en-BD', {minimumFractionDigits: 2, maximumFractionDigits: 2});

        $(document).on('click', '.wholesale-payment-btn', function () {
            const button = $(this);
            $('#wholesale-payment-url').val(button.data('submit-url'));
            $('#wholesalePaymentForm')[0].reset();
            $('[data-error]').text('');
            $('#wholesale-payment-history').html('<tr><td colspan="4" class="text-center text-muted">Loading...</td></tr>');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('wholesalePaymentModal')).show();
            $.get(button.data('url')).done(function (data) {
                const sale = data.sale;
                wholesaleCurrentDue = Number(sale.due || 0);
                $('#wholesale-payment-customer').html('<div>Name: ' + $('<div>').text(sale.customer_name || '—').html() + '</div><div>Phone: ' + $('<div>').text(sale.customer_phone || '—').html() + '</div>');
                $('#wholesale-payment-order').html('<div>Invoice: ' + $('<div>').text(sale.invoice_no || '—').html() + '</div><div>Date: ' + $('<div>').text(sale.date || '—').html() + '</div><div>Total / Paid: ' + wholesaleMoney(sale.total) + ' / ' + wholesaleMoney(sale.paid) + '</div>');
                $('#wholesale-current-due').text(wholesaleMoney(wholesaleCurrentDue));
                $('#wholesale-payment-amount').attr('max', wholesaleCurrentDue).val(wholesaleCurrentDue.toFixed(2));
                $('#wholesale-remaining-due').text(wholesaleMoney(0));
                $('#wholesale-payment-method').html('<option value="">-- Select Payment Method --</option>' + data.methods.map(method => '<option value="' + method.id + '">' + $('<div>').text(method.name).html() + '</option>').join(''));
                if (data.payments.length) {
                    $('#wholesale-payment-history').html(data.payments.map(payment => '<tr><td>' + $('<div>').text(payment.date).html() + '</td><td>' + $('<div>').text(payment.method).html() + '</td><td>' + $('<div>').text(payment.transaction_id).html() + '</td><td class="text-end">' + wholesaleMoney(payment.amount) + '</td></tr>').join(''));
                } else {
                    $('#wholesale-payment-history').html('<tr><td colspan="4" class="text-center text-muted py-3">No payment history found.</td></tr>');
                }
            }).fail(function () {
                $('#wholesale-payment-history').html('<tr><td colspan="4" class="text-danger text-center">Could not load payment details.</td></tr>');
            });
        });

        $('#wholesale-pay-full').on('click', function () { $('#wholesale-payment-amount').val(wholesaleCurrentDue.toFixed(2)).trigger('input'); });
        $('#wholesale-payment-amount').on('input', function () {
            const remaining = Math.max(0, wholesaleCurrentDue - Number(this.value || 0));
            $('#wholesale-remaining-due').text(wholesaleMoney(remaining));
        });
        $('#wholesalePaymentForm').on('submit', function (event) {
            event.preventDefault();
            $('[data-error]').text('');
            const submitUrl = $('#wholesale-payment-url').val();
            if (!submitUrl) {
                toastr.error('Payment URL is missing. Please reopen the payment modal.');
                return;
            }
            const submit = $('#wholesale-payment-submit').prop('disabled', true);
            $.ajax({url: submitUrl, method: 'POST', data: $(this).serialize()})
                .done(function (response) { toastr.success(response.message); window.location.reload(); })
                .fail(function (xhr) {
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        Object.keys(xhr.responseJSON.errors).forEach(key => $('[data-error="' + key + '"]').text(xhr.responseJSON.errors[key][0]));
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        toastr.error(xhr.responseJSON.message);
                    } else { toastr.error('Could not save payment. Please try again.'); }
                })
                .always(function () { submit.prop('disabled', false); });
        });

    </script>
    <script>
        $(document).on('click', '.show-transactions', function () {
            let saleId = $(this).data('id');
            $('#transactionsModal').modal('show');
            $('#transaction-content').html('<div class="spinner-border text-warning" role="status"></div>');

            $.ajax({
                url: "{{ url('sale/transactions') }}/" + saleId,
                type: "GET",
                success: function (data) {
                    $('#transaction-content').html(data);
                },
                error: function () {
                    $('#transaction-content').html('<p class="text-danger">Failed to load transactions.</p>');
                }
            });
        });
    </script>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Initialize chart in each row
            document.querySelectorAll('.successChart').forEach(canvas => {
                const ctx = canvas.getContext('2d');
                const order = parseInt(canvas.dataset.order);
                const rate = parseInt(canvas.dataset.rate);
                const cancelRate = parseInt(canvas.dataset.cancel);
                const color = canvas.dataset.color;
                // Fix canvas size
                canvas.width = 80; // width in px
                canvas.height = 80; // height in px

                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        datasets: [{
                            data: [rate, 100 - rate],
                            backgroundColor: [color, cancelRate === 100 ? '#f53346' : '#f0f0f0'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        cutout: '75%',
                        responsive: false, // prevent resizing
                        plugins: {
                            tooltip: {
                                enabled: false
                            },
                            legend: {
                                display: false
                            }
                        }
                    },
                    // plugins: [{
                    //     id: 'centerText',
                    //     beforeDraw(chart) {
                    //         const {
                    //             ctx,
                    //             width,
                    //             height
                    //         } = chart;
                    //         ctx.save();
                    //         ctx.font = 'bold 12px Arial'; // increase font size
                    //         ctx.fillStyle = '#000';
                    //         ctx.textAlign = 'center';
                    //         ctx.textBaseline = 'middle';
                    //         ctx.fillText(rate + '%', width / 2, height / 2);
                    //         ctx.restore();
                    //     }
                    // }]
                    plugins: [{
                        id: 'centerText',
                        beforeDraw(chart) {
                            const { ctx, width, height } = chart;
                            ctx.save();

                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            ctx.fillStyle = '#000';

                            const line1 = rate + '%';
                            const line2 = order + ' Order';

                            ctx.font = 'bold 14px Arial';
                            ctx.fillText(line1, width / 2, height / 2 - 8);

                            ctx.font = 'bold 11px Arial';
                            ctx.fillText(line2, width / 2, height / 2 + 8);

                            ctx.restore();
                        }
                    }]



                });
            });

            // Modal populate
            document.querySelectorAll('.customer_activity_btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const phone = this.dataset.customer_phone;
                    const updateRoute = this.dataset.update_route;

                    document.getElementById('customer_activity_modalTitle').textContent =
                        'Activity of ' + phone;
                    document.getElementById('updateRouteLink').href = updateRoute;

                    const couriers = ['pathao', 'redx', 'paperfly', 'steadfast'];
                    let total = 0,
                        totalDelivered = 0,
                        totalReturned = 0;

                    couriers.forEach(c => {
                        const delivered = parseInt(this.dataset[`${c}_delivered`]) || 0;
                        const returned = parseInt(this.dataset[`${c}_returned`]) || 0;
                        const sum = delivered + returned;
                        const ratio = sum > 0 ? ((delivered / sum) * 100).toFixed(1) + '%' :
                            '0%';
                        document.getElementById(`${c}_total`).textContent = sum;
                        document.getElementById(`${c}_delivered`).textContent = delivered;
                        document.getElementById(`${c}_returned`).textContent = returned;
                        document.getElementById(`${c}_success_ratio`).textContent = ratio;

                        total += sum;
                        totalDelivered += delivered;
                        totalReturned += returned;
                    });

                    const totalRatio = total > 0 ? ((totalDelivered / total) * 100).toFixed(1) +
                        '%' : '0%';
                    document.getElementById('total_parcel').textContent = total;
                    document.getElementById('total_delivered').textContent = totalDelivered;
                    document.getElementById('total_returned').textContent = totalReturned;
                    document.getElementById('total_success_ratio').textContent = totalRatio;

                    $('#customer_activity_modal').modal('show');
                });
            });
        });
    </script>
@endsection

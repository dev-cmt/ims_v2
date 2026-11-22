@extends('backEnd.layouts.master')
@section('title') Home @endsection
@section('css')
    <style>
        .custom-card {
            margin-block-end: 0 !important;
        }
    </style>
@endsection
@php
    use Illuminate\Support\Facades\DB;

    $currency_sign = DB::table('settings')->where('id', 1)->value('currency_sign') ?? '$';
    // Today's Sold
    $todaySold = $data['todaySold'] ?? '';
    $todayPurchase = $data['todayPurchase'] ?? '';
    $todayExpense = $data['todayExpense'] ?? '';
    $todayProfit = $data['todayProfit'] ?? '';

    // Total Products, Total Stock, Total Purchase Cost, Total Selling Price
    $totalProducts = $data['totalProducts'] ?? '';
    $totalProductQty = $data['totalProductQty'] ?? '';
    $totalPurchaseCost = $data['totalPurchaseCost'] ?? '';
    $totalSellingPrice = $data['totalSellingPrice'] ?? '';
@endphp
@section('body')

    <div class="row">
        <div class="col-md-9">
            <!-- Start::row-1 -->
            <div class="row">
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card primary">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-top justify-content-between">
                                <div class="flex-fill">
                                    <p class="mb-0 text-muted">TODAY SOLD</p>
                                    <div class="d-flex align-items-center">
                                        <span class="fs-5 fw-semibold">{{$currency_sign}}{{  number_format($todaySold, 2)}}</span>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card primary">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-top justify-content-between">
                                <div class="flex-fill">
                                    <p class="mb-0 text-muted">TODAY SOLD - PURCHASE</p>
                                    <div class="d-flex align-items-center">
                                        <span class="fs-5 fw-semibold">{{$currency_sign}}{{number_format($todayPurchase,2)}}</span>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card primary">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-top justify-content-between">
                                <div class="flex-fill">
                                    <p class="mb-0 text-muted">TODAY EXPENSE</p>
                                    <div class="d-flex align-items-center">
                                        <span class="fs-5 fw-semibold">{{$currency_sign}}{{number_format($todayExpense, 2)}}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card primary">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-top justify-content-between">
                                <div class="flex-fill">
                                    <p class="mb-0 text-muted">TODAY SELL PROFIT</p>
                                    <div class="d-flex align-items-center">
                                        <span class="fs-5 fw-semibold">{{$currency_sign}}{{number_format($todayProfit, 2)}}</span>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Start::row-2 -->
            <div class="row">
                {{-- Total Products Card --}}
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card secondary">
                        <div class="card-body">
                            <p class="mb-0 text-muted">TOTAL PRODUCTS</p>
                            <div class="d-flex align-items-center">
                                <span class="fs-5 fw-semibold">{{ $totalProducts }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Total Stock Card --}}
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card secondary">
                        <div class="card-body">
                            <p class="mb-0 text-muted">TOTAL STOCK</p>
                            <div class="d-flex align-items-center">
                                <span class="fs-5 fw-semibold">{{ $totalProductQty }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Total Cost Card --}}
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card secondary">
                        <div class="card-body">
                            <p class="mb-0 text-muted">TOTAL PURCHASED</p>
                            <div class="d-flex align-items-center">
                                <span class="fs-5 fw-semibold">{{ $currency_sign }}{{ number_format($totalPurchaseCost, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Total Price Card --}}
                <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6">
                    <div class="card custom-card hrm-main-card secondary">
                        <div class="card-body">
                            <p class="mb-0 text-muted">TOTAL PRICE</p>
                            <div class="d-flex align-items-center">
                                <span class="fs-5 fw-semibold">{{ $currency_sign }}{{ number_format($totalSellingPrice, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <div class="col-md-3">
            <div class="card custom-card">
                <div class="card-header justify-content-between py-2">
                    <div class="card-title">
                        Order Summary
                    </div>
                    @php
                        $summaryRange = $data['summaryRange'] ?? now()->startOfDay()->format('d-m-Y') . ' - ' . now()->startOfDay()->format('d-m-Y');
                        $summaryStart = $data['summaryStart'] ?? now()->startOfDay();
                        $summaryEnd   = $data['summaryEnd'] ?? now()->startOfDay();

                        $summaryCounts = $data['summaryCounts'] ?? (object)[
                            'on_delivery_count' => 0,
                            'delivery_count' => 0,
                            'return_count' => 0,
                            'return_receive_count' => 0,
                        ];

                        // Extract counts
                        $on_delivery_count = $summaryCounts->on_delivery_count ?? 0;
                        $delivery_count = $summaryCounts->delivery_count ?? 0;
                        $return_count = $summaryCounts->return_count ?? 0;
                        $return_receive_count = $summaryCounts->return_receive_count ?? 0;

                        // Total
                        $total_count = $on_delivery_count + $delivery_count + $return_count + $return_receive_count;

                        // Percentages
                        $on_delivery_percent = $total_count ? round(($on_delivery_count / $total_count) * 100, 1) : 0;
                        $delivery_percent = $total_count ? round(($delivery_count / $total_count) * 100, 1) : 0;
                        $return_percent = $total_count ? round(($return_count / $total_count) * 100, 1) : 0;
                        $return_receive_percent = $total_count ? round(($return_receive_count / $total_count) * 100, 1) : 0;
                    @endphp

                    <input type="text" id="order-summary-range" class="form-control form-control-sm w-auto" data-start="{{ $summaryStart->format('d-m-Y') }}" data-end="{{ $summaryEnd->format('d-m-Y') }}" value="{{ $summaryRange }}">
                </div>

                <div class="card-body p-0">
                    <div class="row g-0 align-items-center">

                        <div class="col-5 d-flex align-items-center justify-content-center position-relative p-2 pt-1">
                            <canvas id="leads-summary" class="chartjs-chart w-100" style="max-height: 150px;"></canvas>
                            <div class="lead-source-value text-center position-absolute">
                                <span class="d-block fs-25 fw-bold">{{ $total_count }}</span>
                                <span class="d-block fs-14">Orders</span>
                            </div>
                        </div>

                        <div class="col-7 p-2 border-start border-block-start-dashed">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fs-14 fw-semibold">
                                    <span class="badge me-2" style="background-color: #36C095;">&nbsp;</span>On Delivered
                                </span>
                                <span class="fs-14 fw-bold">{{ $on_delivery_percent }}%</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fs-14 fw-semibold">
                                    <span class="badge me-2" style="background-color: #9521F3;">&nbsp;</span> Delivered
                                </span>
                                <span class="fs-14 fw-bold">{{ $delivery_percent }}%</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fs-14 fw-semibold">
                                    <span class="badge me-2" style="background-color: #ff0707;">&nbsp;</span> Return
                                </span>
                                <span class="fs-14 fw-bold">{{ $return_percent }}%</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fs-14 fw-semibold">
                                    <span class="badge me-2" style="background-color: #1CA4FF;">&nbsp;</span> Return Received
                                </span>
                                <span class="fs-14 fw-bold">{{ $return_receive_percent }}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>




    </div>

    @php
        $courierSummaryData = $data['courierSummaryData'] ?? [];
    @endphp

    @if(!empty($courierSummaryData) && count($courierSummaryData) > 0)
        <!-- Courier Summaries Row -->
        <div class="row my-3">
            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold text-dark mb-0"><i class="ri-truck-line me-2 text-primary"></i>Courier Order Summaries</h5>
                @php
                    $courierRange = $data['courierRange'] ?? now()->format('d-m-Y') . ' - ' . now()->format('d-m-Y');
                    $courierStart = $data['courierStart'] ?? now()->startOfDay();
                    $courierEnd   = $data['courierEnd'] ?? now()->startOfDay();
                @endphp
                <input type="text" id="courier-summary-range" class="form-control form-control-sm w-auto" data-start="{{ $courierStart->format('d-m-Y') }}" data-end="{{ $courierEnd->format('d-m-Y') }}" value="{{ $courierRange }}">
            </div>
            @foreach($courierSummaryData as $cSummary)
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-3">
                    <div class="card custom-card h-100">
                        <div class="card-header justify-content-between py-2 bg-light">
                            <div class="card-title text-primary fw-bold fs-14">
                                <i class="ri-direction-line me-1"></i>{{ $cSummary['name'] }}
                            </div>
                            <span class="badge {{ ($cSummary['total_entries'] ?? 0) > 0 ? 'bg-primary' : 'bg-secondary' }} text-white fw-bold">All {{ $cSummary['total_entries'] ?? 0 }} Orders</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="row g-0 align-items-center">
                                <div class="col-5 d-flex align-items-center justify-content-center position-relative p-2 pt-1" style="height: 130px;">
                                    <canvas id="courier-summary-chart-{{ $cSummary['id'] }}" class="chartjs-chart w-100 h-100"></canvas>
                                    <div class="lead-source-value text-center position-absolute" style="top: 50%; left: 50%; transform: translate(-50%, -50%); pointer-events: none;">
                                        <span class="d-block fs-18 fw-bold">{{ $cSummary['total_count'] ?? 0 }}</span>
                                        <span class="d-block fs-10 text-muted">Orders</span>
                                    </div>
                                </div>
                                <div class="col-7 p-2 border-start border-block-start-dashed">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fs-12 fw-semibold">
                                            <span class="badge me-1" style="background-color: #36C095;">&nbsp;</span>Delivered
                                        </span>
                                        <span class="fs-12 fw-bold text-success">{{ $cSummary['delivery_count'] }} ({{ $cSummary['delivery_percent'] }}%)</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fs-12 fw-semibold">
                                            <span class="badge me-1" style="background-color: #9521F3;">&nbsp;</span>Partial
                                        </span>
                                        <span class="fs-12 fw-bold" style="color: #9521F3;">{{ $cSummary['partial_delivery_count'] }} ({{ $cSummary['partial_percent'] }}%)</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fs-12 fw-semibold">
                                            <span class="badge me-1" style="background-color: #ff0000;">&nbsp;</span>Return
                                        </span>
                                        <span class="fs-12 fw-bold text-danger">{{ $cSummary['return_count'] }} ({{ $cSummary['return_percent'] }}%)</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fs-12 fw-semibold">
                                            <span class="badge me-1" style="background-color: #1CA4FF;">&nbsp;</span>Exchange
                                        </span>
                                        <span class="fs-12 fw-bold text-info">{{ $cSummary['exchange_count'] }} ({{ $cSummary['exchange_percent'] }}%)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-----------------------------------------------
            HELLO NEW UPDATE DASHBOARD
    ------------------------------------------------>
    <div class="row mb-5">
        <div class="col-lg-4">
            <!--Store Report-->
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Store Report</h5>
                    <span class="fw-bold ">{{now()->format('Y-m-d')}}</span>
                </div>
                <div class="card-body">
                    @php
                        $stores = $data['stores'] ?? '';
                    @endphp
                    <div class="table-responsive">
                        <table class="table text-nowrap">
                            <thead class="table-primary">
                                <tr>
                                    <th scope="col">Store Name</th>
                                    <th scope="col" class="text-end">Sales Item</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stores as $key => $store)
                                <tr>
                                    <td>{{ $store->name }}</td>
                                    <td class="text-end">
                                        <span class="badge bg-primary">{{ $store->total_sales }}</span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>


                    </div>
                </div>
            </div>

            <!-- Order Source -->
            <div class="card custom-card">
                <div class="card-header justify-content-between align-items-center">
                    <h5 class="card-title">Order Source</h5>
                    @php
                        $sourceRange = $data['sourceRange'] ?? [];
                        $sourceStart = $data['sourceStart'] ?? [];
                        $sourceEnd = $data['sourceEnd'] ?? [];
                        $badgeColors = $data['badgeColors'] ?? [];
                        $sourceData = $data['sourceData'] ?? [];
                        $totalDeals = $data['totalDeals'] ?? 0;
                    @endphp

                    <input type="text" id="order-source-range" class="form-control form-control-sm w-auto" data-start="{{ $sourceStart->format('d-m-Y') }}" data-end="{{ $sourceEnd->format('d-m-Y') }}" value="{{ $sourceRange }}">
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <h4 class="fw-bold mb-0">{{ $totalDeals }}</h4>
                        <span class="badge bg-success-subtle text-success ms-3">{{ $totalDeals>0 ? round($totalDeals/100,2) : 0 }}%</span>
                    </div>

                    <div class="progress mb-4" style="height:8px;">
                        @foreach($sourceData as $source=>$count)
                            <div class="progress-bar bg-{{ $badgeColors[$source] ?? 'dark' }}" style="width:{{ $totalDeals>0 ? round($count/$totalDeals*100,1) : 0 }}%"></div>
                        @endforeach
                    </div>

                    <ul class="list-unstyled mb-0">
                        @foreach($sourceData as $source=>$count)
                            <li class="d-flex justify-content-between mb-2">
                                <span class="fw-semibold text-{{ $badgeColors[$source] ?? 'dark' }}">{{ ucwords($source) }}</span>
                                <small class="text-muted">{{ $count }} Sale</small>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

        </div>

        <div class="col-lg-8">
            @php
                $todayOrdersRaw = $data['todayOrdersRaw'] ?? [];
                $yesterdayOrdersRaw = $data['yesterdayOrdersRaw'] ?? [];

                // Fill missing hours with 0
                $todayOrders = [];
                $yesterdayOrders = [];

                // Prepare hours 0-23
                $hours = range(0, 23);

                foreach($hours as $h){
                    $todayOrders[$h] = $todayOrdersRaw[$h] ?? 0;
                    $yesterdayOrders[$h] = $yesterdayOrdersRaw[$h] ?? 0;
                }

                // Format hour labels 12 AM, 1 AM ... 11 PM
                $hourLabels = array_map(function($h){
                    return date('g A', mktime($h, 0));
                }, $hours);
            @endphp
            <!--Hourly Order Report-->
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Hourly Order Report</h5>
                </div>
                <div class="card-body pb-5">
                    <canvas id="hourlySalesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <!--Today Activity-->
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Today Activity</h5>
                </div>
                <div class="card-body">
                    @php
                        $statusLabels = $data['statusLabels'] ?? [];
                        $todayActivity = $data['todayActivity'] ?? [];
                    @endphp

                    <ul class="list-group mb-0">
                        @foreach($statusLabels as $status => $label)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $loop->iteration }}. {{ $label }}</span>
                                <span>{{ $todayActivity[$status] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <!--Today Report-->
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Today Report</h5>
                </div>
                <div class="card-body">
                    @php
                        $statusLabels = [
                            0  => 'Pending',
                            1  => 'Confirmed',
                            2  => 'Hold',
                            3  => 'Canceled',
                            4  => 'Print',
                            5  => 'Stock out',
                            6  => 'Packaged',
                            7  => 'Courier Entry',
                            8  => 'On Delivery',
                            9  => 'Delivered',
                            10 => 'Partial Delivered',
                            11 => 'Return',
                            12 => 'Return Received',
                            13 => 'Exchange',
                        ];

                        $todaySales = $data['todaySales'] ?? [];
                    @endphp
                    <ul class="list-group mb-0">
                        @foreach($statusLabels as $status => $label)
                            <li class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <span class="avatar avatar-sm bg-light text-default fw-semibold">{{ $loop->iteration }}</span>
                                    </div>
                                    <div class="flex-fill">
                                        <p class="mb-0 fw-semibold">{{ $label }}</p>
                                    </div>
                                    <div>
                                        <span class="text-success">{{ $todaySales[$status] ?? 0 }}</span>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                </div>
            </div>

            <!--Order Location-->
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <div class="card-title"> Order Location </div>
                </div>
                <div class="card-body p-0">
                    @php
                        $salesPerCity = $data['salesPerCity'] ?? collect();

                        $cities = $data['cities'] ?? collect();
                        $colors = ['primary','secondary','danger','info','warning','success','pink','orange','purple'];
                        $i = 0;
                    @endphp

                    <div class="row g-0">
                        <div class="col-12 sales-visitors-countries">
                            <div style="height:375px; overflow:auto;">
                                <ul class="list-unstyled p-4 my-auto">
                                    @foreach($salesPerCity as $cityId => $count)
                                        @isset($cities[$cityId])
                                            <li class="mb-3 d-flex justify-content-between align-items-center">
                                                <span class="fs-12">
                                                    <i class="ri-checkbox-blank-circle-fill me-2 text-{{ $colors[$i++ % count($colors)] }}"></i>
                                                    {{ $cities[$cityId] }}
                                                </span>
                                                <span class="fw-semibold">{{ $count }}</span>
                                            </li>
                                        @endisset
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <div class="col-lg-7">
            <!-- Order Cancel Reason -->
            <div class="card custom-card shadow-sm border-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title">Order Cancel Reason</h5>
                    @php
                        $cancelRange = $data['cancelRange'] ?? [];
                        $cancelStart = $data['cancelStart'] ?? [];
                        $cancelEnd = $data['cancelEnd'] ?? [];
                        $cancelReasons = $data['cancelReasons'] ?? [];
                        $canceledSales = $data['canceledSales'] ?? collect();
                        $othersTotal = $data['othersTotal'] ?? 0;
                    @endphp
                    <input type="text" id="order-cancel-range" class="form-control form-control-sm w-auto" data-start="{{ $cancelStart->format('d-m-Y') }}" data-end="{{ $cancelEnd->format('d-m-Y') }}" value="{{ $cancelRange }}">
                </div>
                <div class="card-body">
                    <ul class="list-group mb-0">
                        @foreach($cancelReasons as $reason)
                            @if($reason!=='Others')
                                <li class="list-group-item d-flex justify-content-between">
                                    {{ $reason }} <span class="badge bg-danger rounded-pill">{{ $canceledSales[$reason] ?? 0 }}</span>
                                </li>
                            @endif
                        @endforeach
                        @if($othersTotal > 0)
                            <li class="list-group-item d-flex justify-content-between">
                                Others <span class="badge bg-secondary rounded-pill">{{ $othersTotal }}</span>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>


            @php
                $completedRange = $data['completedRange'] ?? [];
                $cancelledRange = $data['cancelledRange'] ?? [];
                $returnRange    = $data['returnRange'] ?? [];
                $completedStart = $data['completedStart'] ?? [];
                $completedEnd   = $data['completedEnd'] ?? [];
                $cancelledStart = $data['cancelledStart'] ?? [];
                $cancelledEnd   = $data['cancelledEnd'] ?? [];
                $returnStart    = $data['returnStart'] ?? [];
                $returnEnd      = $data['returnEnd'] ?? [];

                // Top 10 completed products
                $completedProducts = $data['completedProducts'] ?? [];
                // Top 10 cancelled products
                $cancelledProducts = $data['cancelledProducts'] ?? [];
                // Top 10 return products
                $returnProducts = $data['returnProducts'] ?? [];
            @endphp
            <!-- Completed Sales Table -->
            <div class="card custom-card mb-4">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Top 10 Completed Products</h5>
                    <input type="text" id="completed-range" class="form-control form-control-sm w-auto" data-start="{{ $completedStart->format('d-m-Y') }}" data-end="{{ $completedEnd->format('d-m-Y') }}" value="{{ $completedRange }}">
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>#</th>
                                    <th>Product Name</th>
                                    <th class="text-end">Total Sold</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($completedProducts as $index => $product)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $product->name }}</td>
                                        <td class="text-end">
                                            <span class="badge bg-success">{{ $product->total_sold }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center">No completed sales this month.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Cancelled Sales Table -->
            <div class="card custom-card mb-4">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Top 10 Cancelled Products</h5>
                    <input type="text" id="cancelled-range" class="form-control form-control-sm w-auto" data-start="{{ $cancelledStart->format('d-m-Y') }}" data-end="{{ $cancelledEnd->format('d-m-Y') }}" value="{{ $cancelledRange }}">
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>#</th>
                                    <th>Product Name</th>
                                    <th class="text-end">Total Cancelled</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cancelledProducts as $index => $product)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $product->name }}</td>
                                        <td class="text-end">
                                            <span class="badge bg-danger">{{ $product->total_cancelled }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center">No cancelled sales this month.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Return Sales Table -->
            <div class="card custom-card">
                <div class="card-header justify-content-between">
                    <h5 class="card-title">Top 10 Return Products</h5>
                    <input type="text" id="return-range" class="form-control form-control-sm w-auto" data-start="{{ $returnStart->format('d-m-Y') }}" data-end="{{ $returnEnd->format('d-m-Y') }}" value="{{ $returnRange }}">
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>#</th>
                                    <th>Product Name</th>
                                    <th class="text-end">Total Return</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($returnProducts as $index => $product)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $product->name }}</td>
                                        <td class="text-end">
                                            <span class="badge bg-warning">{{ $product->total_return }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center">No return sales this month.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>


    </div>
@endsection

@section('js')
<script src="{{ asset('backEnd/assets/libs/chart.js/chart.min.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('leads-summary').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['On Delivered','Delivered', 'Return', 'Return Received'],
                datasets: [{
                    data: [{{ $on_delivery_percent }}, {{ $delivery_percent }}, {{ $return_percent }}, {{ $return_receive_percent }}],
                    backgroundColor: ['#36C095', '#9521F3', '#FF6007', '#1CA4FF'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + '%';
                            }
                        }
                    }
                }
            }
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        @if(!empty($courierSummaryData))
            @foreach($courierSummaryData as $cSummary)
                (function() {
                    var el = document.getElementById('courier-summary-chart-{{ $cSummary["id"] }}');
                    if (el) {
                        var dPercent = {{ $cSummary['delivery_percent'] }};
                        var pPercent = {{ $cSummary['partial_percent'] }};
                        var rPercent = {{ $cSummary['return_percent'] }};
                        var ePercent = {{ $cSummary['exchange_percent'] }};
                        var isZero = (dPercent === 0 && pPercent === 0 && rPercent === 0 && ePercent === 0);

                        new Chart(el.getContext('2d'), {
                            type: 'doughnut',
                            data: {
                                labels: isZero ? ['No Orders'] : ['Delivery', 'Partial Delivery', 'Return', 'Exchange'],
                                datasets: [{
                                    data: isZero ? [100] : [dPercent, pPercent, rPercent, ePercent],
                                    backgroundColor: isZero ? ['#e9ecef'] : ['#36C095', '#9521F3', '#FF6007', '#1CA4FF'],
                                    borderWidth: 0
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '70%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        enabled: !isZero,
                                        callbacks: {
                                            label: function(context) {
                                                return context.label + ': ' + context.parsed + '%';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                })();
            @endforeach
        @endif
    });
</script>

<script>
    const ctx = document.getElementById('hourlySalesChart').getContext('2d');

    const chart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($hourLabels),
            datasets: [
                {
                    label: 'Yesterday Orders',
                    data: @json(array_values($yesterdayOrders)),
                    backgroundColor: 'rgba(173, 216, 230, 0.5)',
                    borderColor: 'rgba(173, 216, 230, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Today Orders',
                    data: @json(array_values($todayOrders)),
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    precision: 0
                }
            }
        }
    });
</script>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    /**
     * Initialize a date range picker with unified behavior
     * @param {string} selector - The input selector
     * @param {string} queryKey - URL query parameter key
     */
    function initDateRangePicker(selector, queryKey) {
        const input = document.querySelector(selector);
        if (!input) return;

        flatpickr(input, {
            mode: "range",
            dateFormat: "d-m-Y",  // all use d-m-Y
            allowInput: true,
            defaultDate: [
                input.dataset.start,
                input.dataset.end
            ],
            onClose: function(dates) {
                if (!dates.length) return;

                const formatDMY = d =>
                    d.getDate().toString().padStart(2,'0') + '-' +
                    (d.getMonth() + 1).toString().padStart(2,'0') + '-' +
                    d.getFullYear();

                const start = formatDMY(dates[0]);
                const end   = dates.length === 2 ? formatDMY(dates[1]) : start;

                const url = new URL(window.location.href);
                url.searchParams.set(queryKey, start + ' - ' + end);
                window.location.href = url.toString();
            }
        });
    }

    // Initialize all pickers with d-m-Y
    initDateRangePicker("#order-summary-range", "summary_range");
    initDateRangePicker("#courier-summary-range", "courier_range");
    initDateRangePicker("#order-source-range", "source_range");
    initDateRangePicker("#order-cancel-range", "cancel_range");
    initDateRangePicker("#completed-range", "completed_range");
    initDateRangePicker("#cancelled-range", "cancelled_range");
    initDateRangePicker("#return-range", "return_range");
</script>

@endsection

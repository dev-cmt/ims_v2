@extends('backEnd.layouts.master')
@section('title') Product Wise Order Status @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">Product Wise Order Status</div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-12">
                    <form action="" method="get" id="supplier_form">
                        <div class="row">
                            <div class="col-md-2">
                                <input type="text" name="date_range" class="form-control form-control-sm" required id="date_range"
                                       value="{{ request()->query('date_range') ?? '' }}"
                                       placeholder="Select Date or Date Range">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-sm btn-info btn-wave waves-effect waves-light">
                                    <i class="ti ti-search d-inline-block"></i> Search
                                </button>
                                <a href="{{ route('report.product.wise.order.status') }}" class="btn btn-sm btn-dark btn-wave waves-effect waves-light">
                                    <i class="ti ti-refresh-dot d-inline-block"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-wrap">
                    <thead>
                        <tr>
                            <th>SL.</th>
                            <th>Product</th>
                            <th>Total</th>
                            <th>Pending</th>
                            <th>Confirmed</th>
                            <th>Hold</th>
                            <th>Canceled</th>
                            <th>Print</th>
                            <th>Stockout</th>
                            <th>Packaged</th>
                            <th>Courier Entry</th>
                            <th>On Delivery</th>
                            <th>Delivered</th>
                            <th>Partial Delivered</th>
                            <th>Return</th>
                            <th>Return Received</th>
                            <th>Exchange</th>
                        </tr>
                    </thead>
                    <tbody>
                    @php
                        $i = 1;

                        // Sort $data by total_orders dynamically
                        $sortedData = collect($data)->sortByDesc(function($item){
                            foreach($item as $v){
                                if(is_array($v) && isset($v['total_orders'])){
                                    return $v['total_orders'];
                                }
                            }
                            return 0;
                        })->values();

                        // Initialize totals
                        $total_orders = $pending_orders = $processing_orders = $hold_orders = $canceled_orders =
                        $print_orders = $stockout_orders = $packaged_orders = $courier_entry_orders = $on_delivery_orders =
                        $delivered_orders = $partial_delivered_orders = $return_orders = $return_received_orders = $exchange_orders = 0;
                    @endphp

                    @if(count($sortedData) > 0)
                        @foreach($sortedData as $item)
                            @php
                                $product_name = '';
                                $counts = [];

                                foreach($item as $k => $v){
                                    if(is_array($v) && isset($v['total_orders'])){
                                        $counts = $v;
                                    } else {
                                        $product_name = $v;
                                    }
                                }

                                // Add to totals
                                $total_orders += $counts['total_orders'];
                                $pending_orders += $counts['pending_orders'];
                                $processing_orders += $counts['processing_orders'];
                                $hold_orders += $counts['hold_orders'];
                                $canceled_orders += $counts['canceled_orders'];
                                $print_orders += $counts['print_orders'];
                                $stockout_orders += $counts['stockout_orders'];
                                $packaged_orders += $counts['packaged_orders'];
                                $courier_entry_orders += $counts['courier_entry_orders'];
                                $on_delivery_orders += $counts['on_delivery_orders'];
                                $delivered_orders += $counts['delivered_orders'];
                                $partial_delivered_orders += $counts['partial_delivered_orders'];
                                $return_orders += $counts['return_orders'];
                                $return_received_orders += $counts['return_received_orders'];
                                $exchange_orders += $counts['exchange_orders'];
                            @endphp
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td class="text-nowrap">{{ $product_name }}</td>
                                @foreach($counts as $value)
                                    <td>{{ $value }}</td>
                                @endforeach
                            </tr>
                        @endforeach

                        <tr style="font-weight: bold;">
                            <td></td>
                            <td>Total</td>
                            <td>{{ $total_orders }}</td>
                            <td>{{ $pending_orders }}</td>
                            <td>{{ $processing_orders }}</td>
                            <td>{{ $hold_orders }}</td>
                            <td>{{ $canceled_orders }}</td>
                            <td>{{ $print_orders }}</td>
                            <td>{{ $stockout_orders }}</td>
                            <td>{{ $packaged_orders }}</td>
                            <td>{{ $courier_entry_orders }}</td>
                            <td>{{ $on_delivery_orders }}</td>
                            <td>{{ $delivered_orders }}</td>
                            <td>{{ $partial_delivered_orders }}</td>
                            <td>{{ $return_orders }}</td>
                            <td>{{ $return_received_orders }}</td>
                            <td>{{ $exchange_orders }}</td>
                        </tr>
                    @else
                        <tr>
                            <td colspan="17" class="text-danger text-center">No Data Available</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>

    <script type="text/javascript">
        $('.select2').select2();

        flatpickr("#date_range", {
            mode: "range",
            dateFormat: "d-m-Y",
        });
    </script>
@endsection

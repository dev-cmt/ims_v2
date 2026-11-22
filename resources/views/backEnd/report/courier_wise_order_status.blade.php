@extends('backEnd.layouts.master')
@section('title') Courier Wise Order Status @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
@endsection

@php
    //$currency_sign = $data['settings']->currency_sign;
@endphp

@section('body')
    {{-- @dd($profitLoss); --}}
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Courier Wise Order Status
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-12">
                    <form action="" method="get" id="supplier_form">
                        <div class="row">
                            <form action="" method="get">
                                <div class="col-md-2">
                                    <input type="text" name="date_range" class="form-control form-control-sm" required id="date_range" value="{{request()->query('date_range')??""}}"
                                           placeholder="Select Date or Date Range">

                                </div>

                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-info btn-wave waves-effect waves-light">
                                        <i class="ti ti-search d-inline-block"></i> Search
                                    </button>

                                    <a href="{{route('report.product.wise.order.status')}}" class="btn btn-sm btn-dark btn-wave waves-effect waves-light">
                                        <i class="ti ti-refresh-dot d-inline-block"></i> Reset
                                    </a>
                                </div>
                            </form>
                            {{--<div class="col-md-4">
                                <div class="btn-list mt-md-0">
                                    <button type="submit" class="btn btn-info btn-wave waves-effect waves-light">
                                        <i class="ti ti-search d-inline-block"></i> Search
                                    </button>

                                    <a href="{{route('report.stocks')}}" class="btn btn-dark btn-wave waves-effect waves-light">
                                        <i class="ti ti-refresh-dot d-inline-block"></i> Reset
                                    </a>
                                </div>
                            </div>--}}

                            {{--<div class="col-md-4" style="margin-top: 28px">
                                <div class="btn-list mt-md-0">
                                    <button type="submit" class="btn btn-primary btn-wave waves-effect waves-light">
                                        <i class="ri-filter-3-fill me-2 align-middle d-inline-block"></i>Filters
                                    </button>

                                    <button type="submit" class="btn btn-outline-danger btn-wave waves-effect waves-light">
                                        <i class="ri-refresh-fill me-2 align-middle d-inline-block"></i>Reset
                                    </button>

                                    <button type="submit" class="btn btn-outline-secondary btn-wave waves-effect waves-light">
                                        <i class="ri-printer-line me-2 align-middle d-inline-block"></i>Print
                                    </button>
                                </div>
                            </div>--}}
                        </div>
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-wrap">
                    <thead>
                    <tr>
                        <th>SL.</th>
                        <th>Courier</th>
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
                    @php($i=1)
                    @if(count($data) > 0)
                        @foreach($data as $key => $item)
                            <tr>
                                <td>{{$i++}}</td>
                                <td class="text-nowrap">{{$item[$key]}}</td>
                                @foreach($item[$key+1] as $k => $kd)
                                    <td>{{$kd}}</td>
                                @endforeach
                            </tr>
                        @endforeach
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
            //defaultDate: new Date()
        });
    </script>

@endsection


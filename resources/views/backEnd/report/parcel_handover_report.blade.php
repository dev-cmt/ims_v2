@extends('backEnd.layouts.master')
@section('title') Parcel Handover Report @endsection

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
                Parcel Handover Report
            </div>
            <div class="d-flex gap-1">
                {{-- <a href="javascript:void(0)" class="btn btn-sm btn-info print d-flex align-items-center">
                    <svg  xmlns="http://www.w3.org/2000/svg"  width="15"  height="15"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-printer"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M17 17h2a2 2 0 0 0 2 -2v-4a2 2 0 0 0 -2 -2h-14a2 2 0 0 0 -2 2v4a2 2 0 0 0 2 2h2" /><path d="M17 9v-4a2 2 0 0 0 -2 -2h-6a2 2 0 0 0 -2 2v4" /><path d="M7 13m0 2a2 2 0 0 1 2 -2h6a2 2 0 0 1 2 2v4a2 2 0 0 1 -2 2h-6a2 2 0 0 1 -2 -2z" /></svg>
                    &nbsp;Print
                </a> --}}
                <a href="{{ route('report.parcel.handover.sales', ['date_range' => request()->query('date_range') ]) }}"
                    target="_blank" class="btn btn-sm btn-success"> <i class="ti ti-printer"></i> Sales </a>

                <a href="javascript:void(0)" class="btn btn-sm btn-info print"><i class="ti ti-printer"></i>Print</a>
                <a href="javascript:void(0)" class="btn btn-sm btn-primary print2"><i class="ti ti-printer"></i>Print2</a>
                <form action="{{route('report.parcel.handover.export')}}" method="post">
                    @csrf
                    <input type="hidden" name="date_range" value="{{request()->query('date_range')}}">
                    <input type="hidden" name="courier" value="{{request()->query('courier')}}">
                    <button type="submit" class="btn btn-sm btn-warning export d-flex align-items-center">
                        <svg  xmlns="http://www.w3.org/2000/svg"  width="15"  height="15"  viewBox="0 0 24 24"  fill="none"  stroke="currentColor"  stroke-width="2"  stroke-linecap="round"  stroke-linejoin="round"  class="icon icon-tabler icons-tabler-outline icon-tabler-download"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2" /><path d="M7 11l5 5l5 -5" /><path d="M12 4l0 12" /></svg>
                        &nbsp;CSV
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="row">
                        <form action="" method="get" class="d-flex gap-1">
                            <div class="">
                                <input type="text" name="date_range" class="form-control form-control-sm" required id="date_range"
                                       value="{{request()->query('date_range')??date('d-m-Y')}}"
                                       placeholder="Date Range" autocomplete="off">
                            </div>
                            <div>
                                <select name="courier" id="courier" class="form-select form-select-sm">
                                    <option value="">--Select Courier--</option>
                                    @foreach($couriers as $courier_id => $courier_name)
                                        <option value="{{$courier_id}}" {{request()->query('courier') == $courier_id?"selected":""}}>{{$courier_name}}</option>
                                    @endforeach
                                </select>

                            </div>
                            <div class="">
                                <input type="submit" class="btn btn-success btn-sm" value="Search">
                                <a href="{{route('report.parcel.handover')}}" class="btn btn-dark btn-sm">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-12">
                    <b>Total Handover: <span class="text-danger">{{ $data->total() }}</span></b>
                </div>
            </div>
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-wrap">
                    <thead>
                    <tr>
                        <th width="1%">SL.</th>
                        <th>Invoice No</th>
                        <th>Courier</th>
                        <th>Received Time</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($data) > 0)
                        @foreach($data as $key => $parcel)
                            <tr>
                                <td>{{$i++}}</td>
                                <td class="text-nowrap">{{$parcel->get_sale->invoice_no}}</td>
                                <td>{{$parcel->get_sale->get_courier?$parcel->get_sale->get_courier->name:"---"}}</td>
                                <td>{{date('d-m-Y h:i:s A',strtotime($parcel->created_at))}}</td>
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
            {{$data->links('backEnd.includes.paginate')}}
        </div>
    </div>



@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>

    <script type="text/javascript">
        $('.select2').select2();
        $('#query').focus();

        flatpickr("#date_range", {
            mode: "range",
            dateFormat: "d-m-Y",
            //defaultDate: new Date()
        });

        $(document).on('click', '.print', function() {
            var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
            $.ajax({
                url: '{{ route('report.parcel.handover.print') }}',
                type: 'POST',
                data: {
                    _token: CSRF_TOKEN,
                    'date_range': $('#date_range').val(),
                    'courier': $('#courier').val()
                },
                success: function(data) {
                    newWin = window.open("");
                    newWin.document.write(data);
                    newWin.document.close();
                }
            });
        });

        $(document).on('click', '.print2', function() {
            var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
            $.ajax({
                url: '{{ route('report.parcel.handover.print2') }}',
                type: 'POST',
                data: {
                    _token: CSRF_TOKEN,
                    'date_range': $('#date_range').val(),
                    'courier': $('#courier').val()
                },
                success: function(data) {
                    newWin = window.open("");
                    newWin.document.write(data);
                    newWin.document.close();
                }
            });
        });

    </script>

@endsection


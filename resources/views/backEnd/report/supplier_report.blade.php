@extends('backEnd.layouts.master')
@section('title') Supplier Report @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
@endsection

@php
    $currency_sign = $data['settings']->currency_sign;
@endphp

@section('body')
    {{-- @dd($profitLoss); --}}
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Supplier Report
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-12">
                    <form action="" method="get" id="supplier_form">
                        <div class="row">
                            <div class="col-md-4">
                                <select class="form-control form-select select2" name="supplier_id" id="supplier_id">
                                    <option value="">--Select Supplier--</option>
                                    @foreach($data['suppliers'] as $key => $supplier)
                                        <option value="{{$key}}" {{request()->query('supplier_id')==$key?"selected":""}}>{{$supplier}}</option>
                                    @endforeach
                                </select>
                            </div>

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
                <table id="mytable" class="table table-bordered text-nowrap">
                    <thead>
                    <tr>
                        <th>SL.</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th class="text-center">Due</th>
                        <th class="text-center">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($data['suppliers_due'])>0)
                        @foreach ($data['suppliers_due'] as $key => $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>{{ $item->name }}</td>
                                <td>{{ $item->phone }}</td>
                                <td>{{ $item->address }}</td>
                                <td class="text-center">{{$currency_sign}}{{ number_format($item->balance,2) }}</td>
                                <td class="text-center">
                                    @if($item->status == 1)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="3" class="text-danger text-center">No Data Available</td>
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
        $(document).on('change', '#supplier_id', function () {
            $('#supplier_form').submit();
        });
    </script>

@endsection


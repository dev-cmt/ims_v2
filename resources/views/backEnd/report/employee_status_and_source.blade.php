@extends('backEnd.layouts.master')
@section('title') Employees (Status & Source) @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>

    <style>
        table td, th {
            font-size: 12px !important;
        }
    </style>
@endsection

@php
    //$currency_sign = $data['settings']->currency_sign;
@endphp

@section('body')
    {{-- @dd($profitLoss); --}}
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Employees (Status & Source)
            </div>
            <div>
                <form action="{{route('report.employees.status.source.csv.export')}}" method="post">
                    @csrf
                    <input type="hidden" name="type" value="{{request()->query('type')}}">
                    <input type="hidden" name="date_range" value="{{request()->query('date_range')}}">
                    <button type="submit" class="btn btn-sm btn-warning export d-flex align-items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-download">
                            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                            <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/>
                            <path d="M7 11l5 5l5 -5"/>
                            <path d="M12 4l0 12"/>
                        </svg>
                        &nbsp;CSV
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="d-flex justify-content-between">
                        <form action="" method="get" class="d-flex align-items-center gap-1">
                            <input type="hidden" name="type" value="{{request()->query('type')}}">
                            <div>
                                <input type="text" name="date_range" class="form-control form-control-sm" required id="date_range"
                                       value="{{request()->query('date_range')??date('d-m-Y')}}"
                                       placeholder="Select Date or Date Range">
                            </div>

                            <div>
                                <button type="submit" class="btn btn-sm btn-info btn-wave waves-effect waves-light">
                                    <i class="ti ti-search d-inline-block"></i> Search
                                </button>

                                <a href="{{route('report.employees.status.source','type=status')}}" class="btn btn-sm btn-dark btn-wave waves-effect waves-light">
                                    <i class="ti ti-refresh-dot d-inline-block"></i> Reset
                                </a>
                            </div>
                        </form>

                        <div class="d-flex gap-1 flex-wrap align-items-center">
                            <form action="" class=" d-flex align-items-center flex-wrap gap-1">
                                <div>
                                    <form action="" method="get">
                                        <input type="hidden" name="date_range" value="{{request()->query('date_range')}}">
                                        <button type="submit" value="status" name="type"
                                                class="btn {{request()->query('type') == 'status'?"btn-danger" :"btn-outline-danger"}} btn-sm">Status
                                        </button>
                                        <button type="submit" value="source" name="type"
                                                class="btn {{request()->query('type') == 'source'?"btn-danger" :"btn-outline-danger"}} btn-sm">Source
                                        </button>
                                    </form>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-wrap">
                    <thead>
                    <tr>
                        <th width="1%" class="text-center">SL.</th>
                        <th>Employee</th>
                        @if(request()->query('type') == 'status')
                            <th class="text-center">Total</th>
                            <th class="text-center">Pending</th>
                            <th class="text-center">Confirmed</th>
                            <th class="text-center">Hold</th>
                            <th class="text-center">Canceled</th>
                            <th class="text-center">Print</th>
                            <th class="text-center">Stockout</th>
                            <th class="text-center">Packaged</th>
                            <th class="text-center">Courier Entry</th>
                            <th class="text-center">On Delivery</th>
                            <th class="text-center">Delivered</th>
                            <th class="text-center">Partial Delivered</th>
                            <th class="text-center">Return</th>
                            <th class="text-center">Return Received</th>
                            <th class="text-center">Exchange</th>
                        @elseif(request()->query('type') == 'source')
                            <th class="text-center">Total</th>
                            <th class="text-center">Direct</th>
                            <th class="text-center">Incomplete</th>
                            <th class="text-center">Whatsapp</th>
                            <th class="text-center">Page</th>
                            <th class="text-center">Call</th>
                            <th class="text-center">Instagram</th>
                            <th class="text-center">Office Sale</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                        $i = 1;
                        $total = 0;
                        $pending = 0;
                        $processing = 0;
                        $hold = 0;
                        $canceled = 0;
                        $print = 0;
                        $stockout = 0;
                        $packaged = 0;
                        $courier_entry = 0;
                        $on_delivery = 0;
                        $delivered = 0;
                        $partial_delivered = 0;
                        $s_return = 0;
                        $return_received = 0;
                        $exchange = 0;

                        $total_source = 0;
                        $s_direct = 0;
                        $s_incomplete = 0;
                        $s_whatsapp = 0;
                        $s_page = 0;
                        $s_call = 0;
                        $s_instagram = 0;
                        $s_office_sale = 0;
                    ?>
                    @if(count($data) > 0)
                        @foreach($data as $key => $item)
                            <?php
                                $total += $item->total;
                                $pending += $item->pending;
                                $processing += $item->processing;
                                $hold += $item->hold;
                                $canceled += $item->canceled;
                                $print += $item->print;
                                $stockout += $item->stockout;
                                $packaged += $item->packaged;
                                $courier_entry += $item->courier_entry;
                                $on_delivery += $item->on_delivery;
                                $delivered += $item->delivered;
                                $partial_delivered += $item->partial_delivered;
                                $s_return += $item->s_return;
                                $return_received += $item->return_received;
                                $exchange += $item->exchange;

                                $total_source += $item->total_source;
                                $s_direct += $item->s_direct;
                                $s_incomplete += $item->s_incomplete;
                                $s_whatsapp += $item->s_whatsapp;
                                $s_page += $item->s_page;
                                $s_call += $item->s_call;
                                $s_instagram += $item->s_instagram;
                                $s_office_sale += $item->s_office_sale;
                            ?>
                            <tr>
                                <td width="1%" class="text-center">{{$i++}}</td>
                                <td>{{$item->get_user->name}}</td>
                                @if(request()->query('type') == 'status')
                                    <td class="text-center">{{$item->total}}<br>
                                        <span class="text-success">100%</span>
                                    </td>
                                    <td class="text-center">{{$item->pending}} <br>
                                        <span class="text-info">{{$item->pending>0?number_format($item->pending/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->processing}} <br>
                                        <span class="text-info">{{$item->processing>0?number_format($item->processing/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->hold}} <br>
                                        <span class="text-info">{{$item->hold>0?number_format($item->hold/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->canceled}} <br>
                                        <span class="text-info">{{$item->canceled>0?number_format($item->canceled/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->print}} <br>
                                        <span class="text-info">{{$item->print>0?number_format($item->print/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->stockout}} <br>
                                        <span class="text-info">{{$item->stockout>0?number_format($item->stockout/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->packaged}} <br>
                                        <span class="text-info">{{$item->packaged>0?number_format($item->packaged/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->courier_entry}} <br>
                                        <span class="text-info">{{$item->courier_entry>0?number_format($item->courier_entry/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->on_delivery}} <br>
                                        <span class="text-info">{{$item->on_delivery>0?number_format($item->on_delivery/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->delivered}} <br>
                                        <span class="text-info">{{$item->delivered>0?number_format($item->delivered/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->partial_delivered}} <br>
                                        <span class="text-info">{{$item->partial_delivered>0?number_format($item->partial_delivered/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_return}} <br>
                                        <span class="text-info">{{$item->s_return>0?number_format($item->s_return/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->return_received}} <br>
                                        <span class="text-info">{{$item->return_received>0?number_format($item->return_received/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->exchange}} <br>
                                        <span class="text-info">{{$item->exchange>0?number_format($item->exchange/$item->total*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route('report.employees.pdf-download', $item->get_user->id) }}" method="GET">
                                            @if(request()->filled('date_range'))
                                                <input type="hidden" name="date_range" value="{{ request()->get('date_range') }}">
                                            @endif
                                            <button type="submit" class="badge bg-primary mb-1 border-0">
                                                <i class="ti ti-download"></i> Download
                                            </button>
                                        </form>
                                    </td>

                                @elseif(request()->query('type') == 'source')
                                    <td class="text-center">{{$item->total_source}}<br>
                                        <span class="text-success">100%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_direct}} <br>
                                        <span class="text-info">{{$item->s_direct>0?number_format($item->s_direct/$item->total_source*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_incomplete}} <br>
                                        <span class="text-info">{{$item->s_incomplete>0?number_format($item->s_incomplete/$item->total_source*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_whatsapp}} <br>
                                        <span class="text-info">{{$item->s_whatsapp>0?number_format($item->s_whatsapp/$item->total_source*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_page}} <br>
                                        <span class="text-info">{{$item->s_page>0?number_format($item->s_page/$item->total_source*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_call}} <br>
                                        <span class="text-info">{{$item->s_call>0?number_format($item->s_call/$item->total_source*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_instagram}} <br>
                                        <span class="text-info">{{$item->s_instagram>0?number_format($item->s_instagram/$item->total_source*100,2):0}}%</span>
                                    </td>
                                    <td class="text-center">{{$item->s_office_sale}} <br>
                                        <span class="text-info">{{$item->s_office_sale>0?number_format($item->s_office_sale/$item->total_source*100,2):0}}%</span>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        <tr class="bg-gray-300">
                            <td></td>
                            <td></td>
                            @if(request()->query('type') == 'status')
                                <th class="text-center fw-bold">{{$total}}<br>
                                    <span class="text-success">100%</span>
                                </th>
                                <th class="text-center fw-bold">{{$pending}} <br>
                                    <span class="text-info">{{$pending>0?number_format($pending/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$processing}} <br>
                                    <span class="text-info">{{$processing>0?number_format($processing/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$hold}} <br>
                                    <span class="text-info">{{$hold>0?number_format($pending/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$canceled}} <br>
                                    <span class="text-info">{{$canceled>0?number_format($canceled/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$print}} <br>
                                    <span class="text-info">{{$print>0?number_format($print/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$stockout}} <br>
                                    <span class="text-info">{{$stockout>0?number_format($stockout/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$packaged}} <br>
                                    <span class="text-info">{{$packaged>0?number_format($packaged/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$courier_entry}} <br>
                                    <span class="text-info">{{$courier_entry>0?number_format($courier_entry/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$on_delivery}} <br>
                                    <span class="text-info">{{$on_delivery>0?number_format($on_delivery/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$delivered}} <br>
                                    <span class="text-info">{{$delivered>0?number_format($delivered/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$partial_delivered}} <br>
                                    <span class="text-info">{{$partial_delivered>0?number_format($partial_delivered/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_return}} <br>
                                    <span class="text-info">{{$s_return>0?number_format($s_return/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$return_received}} <br>
                                    <span class="text-info">{{$return_received>0?number_format($return_received/$total*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$exchange}} <br>
                                    <span class="text-info">{{$exchange>0?number_format($exchange/$total*100,2):0}}%</span>
                                </th>
                            @elseif(request()->query('type') == 'source')
                                <th class="text-center fw-bold">{{$total_source}}<br>
                                    <span class="text-success">100%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_direct}} <br>
                                    <span class="text-info">{{$s_direct>0?number_format($s_direct/$total_source*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_incomplete}} <br>
                                    <span class="text-info">{{$s_incomplete>0?number_format($s_incomplete/$total_source*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_whatsapp}} <br>
                                    <span class="text-info">{{$s_whatsapp>0?number_format($s_whatsapp/$total_source*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_page}} <br>
                                    <span class="text-info">{{$s_page>0?number_format($s_page/$total_source*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_call}} <br>
                                    <span class="text-info">{{$s_call>0?number_format($s_call/$total_source*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_instagram}} <br>
                                    <span class="text-info">{{$s_instagram>0?number_format($s_instagram/$total_source*100,2):0}}%</span>
                                </th>
                                <th class="text-center fw-bold">{{$s_office_sale}} <br>
                                    <span class="text-info">{{$s_office_sale>0?number_format($s_office_sale/$total_source*100,2):0}}%</span>
                                </th>
                            @endif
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
            //defaultDate: new Date()
        });
    </script>

@endsection


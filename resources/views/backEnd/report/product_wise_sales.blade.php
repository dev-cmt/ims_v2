@extends('backEnd.layouts.master')
@section('title') Sales (Product Wise) @endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
    <style>
        .details-cell {
            font-size: 0.825rem;
            line-height: 1.4;
        }
        .details-cell div {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px dashed #e9ebec;
            padding: 2px 0;
        }
        .details-cell div:last-child {
            border-bottom: none;
        }
        .pl-breakdown {
            font-size: 0.72rem;
            font-weight: normal;
            border-top: 1px dashed #ccc;
            margin-top: 2px;
            padding-top: 2px;
        }
    </style>
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Sales (Product Wise)
            </div>
            <div>
                <form action="{{route('report.product.wise.sales.csv.export')}}" method="post">
                    @csrf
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
                    <div class="d-flex justify-content-between align-items-center">
                        <form action="" method="get" class="d-flex align-items-center gap-1">
                            <div>
                                <input type="text" name="date_range" class="form-control form-control-sm" required id="date_range"
                                       value="{{request()->query('date_range')??date('d-m-Y')}}"
                                       placeholder="Select Date or Date Range">
                            </div>

                            <div>
                                <button type="submit" class="btn btn-sm btn-info btn-wave waves-effect waves-light">
                                    <i class="ti ti-search d-inline-block"></i> Search
                                </button>

                                <a href="{{route('report.product.wise.sales')}}" class="btn btn-sm btn-dark btn-wave waves-effect waves-light">
                                    <i class="ti ti-refresh-dot d-inline-block"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-wrap align-middle">
                    <thead>
                    <tr>
                        <th width="1%">SL.</th>
                        <th>Product</th>
                        <th class="text-dark text-center">Pathao</th>
                        <th class="text-dark text-center">Steadfast</th>
                        <th class="text-dark text-center">RedX</th>
                        <th class="text-dark text-center">RX</th>
                        <th class="text-dark text-center">CarryBee</th>
                        <th class="text-dark text-center" style="min-width: 180px;">Sales Details</th>
                        <th class="text-dark text-center" style="min-width: 200px;">Courier Details</th>
                        <th class="text-danger text-center">Purchase Price</th>
                        <th class="text-success text-center">Profit/Loss</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                        $i = 1;
                        $t_pathao             = 0;
                        $t_steadfast          = 0;
                        $t_redx               = 0;
                        $t_rx                 = 0;
                        $t_carrybee           = 0;
                        $t_quantity           = 0;
                        $t_price              = 0;
                        $t_discount           = 0;
                        $t_shipping_cost      = 0;
                        $t_sales_amount       = 0;
                        $t_c_target_amount    = 0;
                        $t_c_collected_amount = 0;
                        $t_c_delivery_charge  = 0;
                        $t_c_cod_charge       = 0;
                        $t_c_discount         = 0;
                        $t_c_paid_amount      = 0;
                        $t_purchase_price     = 0;
                        $t_profit_loss        = 0;
                    ?>
                    @if(count($data) > 0)
                        @foreach($data as $key => $item)
                            <?php
                            $c_paid_amount   = $item->total_c_paid_amount;
                            $profit_loss     = $c_paid_amount - $item->total_purchase_price;
                            $row_total_sales = $item->total_price - $item->total_discount + $item->total_shipping_cost;

                            $t_pathao             += $item->pathao;
                            $t_steadfast          += $item->steadfast;
                            $t_redx               += $item->redx;
                            $t_rx                 += $item->rx;
                            $t_carrybee           += $item->carrybee;
                            $t_quantity           += $item->total_quantity;
                            $t_price              += $item->total_price;
                            $t_discount           += $item->total_discount;
                            $t_shipping_cost      += $item->total_shipping_cost;
                            $t_sales_amount       += $row_total_sales;
                            $t_c_target_amount    += $item->total_c_target_amount;
                            $t_c_collected_amount += $item->total_c_collected_amount;
                            $t_c_delivery_charge  += $item->total_c_delivery_charge;
                            $t_c_cod_charge       += $item->total_c_cod_charge;
                            $t_c_discount         += $item->total_c_discount;
                            $t_c_paid_amount      += $c_paid_amount;
                            $t_purchase_price     += $item->total_purchase_price;
                            $t_profit_loss        += $profit_loss;
                            ?>
                            <tr>
                                <td width="1%">{{$i++}}</td>
                                <td>{{ $item->get_product->name ?? ''}}</td>
                                <td class="text-center">{{$item->pathao}}</td>
                                <td class="text-center">{{$item->steadfast}}</td>
                                <td class="text-center">{{$item->redx}}</td>
                                <td class="text-center">{{$item->rx}}</td>
                                <td class="text-center">{{$item->carrybee}}</td>

                                {{-- Column 1: Sales Details --}}
                                <td class="details-cell">
                                    <div><span>Qty:</span> <strong>{{$item->total_quantity}}</strong></div>
                                    <div><span>Price:</span> <span>{{number_format($item->total_price,2,'.','')}}</span></div>
                                    <div><span>Discount:</span> <span>{{number_format($item->total_discount,2,'.','')}}</span></div>
                                    <div><span>Shipping Fee:</span> <span>{{number_format($item->total_shipping_cost,2,'.','')}}</span></div>
                                    <div><span>Total Amount:</span> <span class="fw-bold text-dark">{{number_format($row_total_sales,2,'.','')}}</span></div>
                                </td>

                                {{-- Column 2: Courier Details --}}
                                <td class="details-cell">
                                    <div><span>C. Target:</span> <span>{{number_format($item->total_c_target_amount,2,'.','')}}</span></div>
                                    <div><span>C. Collected:</span> <span class="text-primary fw-semibold">{{number_format($item->total_c_collected_amount,2,'.','')}}</span></div>
                                    <div><span>C. Del. Charge:</span> <span class="text-success">{{number_format($item->total_c_delivery_charge,2,'.','')}}</span></div>
                                    <div><span>COD Amount:</span> <span class="text-success">{{number_format($item->total_c_cod_charge,2,'.','')}}</span></div>
                                    <div><span>C. Discount:</span> <span class="text-danger">{{number_format($item->total_c_discount,2,'.','')}}</span></div>
                                    <div><span>C. Paid:</span> <span class="text-success fw-bold">{{number_format($c_paid_amount,2,'.','')}}</span></div>
                                </td>

                                {{-- Purchase Price Column --}}
                                <td class="text-center text-danger fw-semibold">
                                    {{number_format($item->total_purchase_price,2,'.','')}}
                                </td>

                                {{-- Profit / Loss Column with Visual Breakdown --}}
                                <td class="text-center {{ $profit_loss >= 0 ? 'text-success' : 'text-danger' }} fw-semibold">
                                    <div>{{number_format($profit_loss,2,'.','')}}</div>
                                    <div class="text-muted pl-breakdown">
                                        ({{number_format($c_paid_amount,2,'.','')}} - {{number_format($item->total_purchase_price,2,'.','')}})
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-300 fw-bold">
                            <td></td>
                            <td>Total</td>
                            <th class="text-center">{{$t_pathao}}</th>
                            <th class="text-center">{{$t_steadfast}}</th>
                            <th class="text-center">{{$t_redx}}</th>
                            <th class="text-center">{{$t_rx}}</th>
                            <th class="text-center">{{$t_carrybee}}</th>

                            {{-- Total Sales Details --}}
                            <th class="details-cell">
                                <div><span>Qty:</span> <strong>{{$t_quantity}}</strong></div>
                                <div><span>Price:</span> <span>{{number_format($t_price,2,'.','')}}</span></div>
                                <div><span>Discount:</span> <span>{{number_format($t_discount,2,'.','')}}</span></div>
                                <div><span>Shipping Fee:</span> <span>{{number_format($t_shipping_cost,2,'.','')}}</span></div>
                                <div><span>Total Amount:</span> <span class="fw-bold text-dark">{{number_format($t_sales_amount,2,'.','')}}</span></div>
                            </th>

                            {{-- Total Courier Details --}}
                            <th class="details-cell">
                                <div><span>C. Target:</span> <span>{{number_format($t_c_target_amount,2,'.','')}}</span></div>
                                <div><span>C. Collected:</span> <span class="text-primary">{{number_format($t_c_collected_amount,2,'.','')}}</span></div>
                                <div><span>C. Del. Charge:</span> <span class="text-success">{{number_format($t_c_delivery_charge,2,'.','')}}</span></div>
                                <div><span>COD Amount:</span> <span class="text-success">{{number_format($t_c_cod_charge,2,'.','')}}</span></div>
                                <div><span>C. Discount:</span> <span class="text-danger">{{number_format($t_c_discount,2,'.','')}}</span></div>
                                <div><span>C. Paid:</span> <span class="text-success">{{number_format($t_c_paid_amount,2,'.','')}}</span></div>
                            </th>

                            {{-- Total Purchase Price --}}
                            <th class="text-center text-danger">
                                {{number_format($t_purchase_price,2,'.','')}}
                            </th>

                            {{-- Total Profit / Loss with Visual Breakdown --}}
                            <th class="text-center {{ $t_profit_loss >= 0 ? 'text-success' : 'text-danger' }}">
                                <div>{{number_format($t_profit_loss,2,'.','')}}</div>
                                <div class="text-muted pl-breakdown">
                                    ({{number_format($t_c_paid_amount,2,'.','')}} - {{number_format($t_purchase_price,2,'.','')}})
                                </div>
                            </th>
                        </tr>
                    @else
                        <tr>
                            <td colspan="11" class="text-danger text-center">No Data Available</td>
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

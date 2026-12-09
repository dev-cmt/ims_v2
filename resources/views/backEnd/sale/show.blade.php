@extends('backEnd.layouts.master')
@section('title')
    View
@endsection

@section('css')
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
    <link href="{{asset('backEnd/assets/libs/toastr/toastr.min.css')}}" rel="stylesheet"/>
@endsection
@php
    $sale = $data['sale'] ?? [];
    $couriers = \Illuminate\Support\Facades\DB::table('couriers')->where('status', 1)->get();
    //$currency_sign = $data['currency_sign'] ?? [];
    //dd($shipping_methods);
    //$general_settings = \Illuminate\Support\Facades\DB::table('general_settings')->where('id',1)->first();
@endphp
@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Sale View
            </div>
            <div class="prism-toggle">
                <a href="{{route('sale.edit',$sale->id)}}" type="button" class="btn btn-sm btn-info">Edit</a>
                <a href="{{ route('sale.index') }}" type="button" class="btn btn-sm btn-danger"><i class="ti ti-chevron-left"></i>Back</a>
            </div>
        </div>
        <div class="card-body">
            <input type="hidden" id="sale_id" value="{{$sale->id}}">
            <div class="row">
                <div class="col-md-7 col-12">
                    <div class="table-responsive mb-md-3 mb-2">
                        <table class="table table-bordered">
                            <thead>
                            <tr>
                                <th>Product(s)</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th width="1%"></th>
                            </tr>
                            </thead>
                            <tbody id="product-put">
                            @if(count($sale->sale_items)>0)
                                @foreach($sale->sale_items as $sale_item)
                                    @if($sale_item->get_product)
                                        <tr>
                                            <input type="hidden" name="product_id[]" id="product_id" class="product_id"
                                                   value="{{$sale_item->product_id}}">
                                            <td class="text-left">
                                                <small class="text-danger">Scanned: <b>{{$sale_item->sku_scan_dates?count(explode(',',$sale_item->sku_scan_dates)):0}}</b></small><br>
                                                @if($sale_item->sku_scan_dates==null || count(explode(',',$sale_item->sku_scan_dates)) < $sale_item->quantity)
                                                    <form action="{{route('sale.view',$sale_item->sale_id)}}" method="get">
                                                        <input type="hidden" name="product_id" value="{{{$sale_item->product_id}}}">
                                                        <input type="hidden" name="sale_id" value="{{$sale_item->sale_id}}">
                                                        <input type="text" name="sku_scan" id="sku_scan" class="form-control form-control-sm border-danger sku_scan"
                                                               value=""
                                                               autofocus required>
                                                    </form>
                                                @endif
                                                {{Str::limit($sale_item->get_product->name,45)}}
                                                @if($sale_item->package)
                                                    <br><small class="badge bg-info-transparent text-info">Package: {{ $sale_item->package->package_name }} ({{ (int) ($sale_item->item_out ?: 1) }} pcs)</small>
                                                @endif
                                                @if($sale_item->get_product->has_variant ==1)
                                                    <br>
                                                    @php($k=0)
                                                    @php($l=1)
                                                    @foreach($sale_item->get_product->get_choice_attributes() as $key => $item)
                                                        @if($k!=0)
                                                            <br>
                                                        @endif
                                                        <small><b>{{$item['attribute_name']}}: </b></small>
                                                        @if($l!=0)
                                                            <br>
                                                        @endif
                                                        @php($p=0)
                                                        @foreach($item['values'] as $key1 => $value)
                                                            <input type="radio" name="attribute_choice[{{$sale_item->get_product->id}}][{{$key}}]"
                                                                   class="attr_checkbox"
                                                                   {{in_array(strtolower($value),explode('-',strtolower($sale_item->attributes)))?'checked':""}} id="attribute_choice_{{$sale_item->get_product->id}}{{$key}}{{$key1}}"
                                                                   value="{{$value}}"
                                                                   required disabled>
                                                            <label class="mb-0 small"
                                                                   for="attribute_choice_{{$sale_item->get_product->id}}{{$key}}{{$key1}}">{{$value}}</label>
                                                            @php($p++)
                                                        @endforeach
                                                        @php($k++)
                                                        @php($l++)
                                                    @endforeach
                                                @endif
                                            </td>
                                            <td>
                                                <input style="width: 60px;border: 1px solid #ddd;" min="1" type="number"
                                                       class="form-control form-control-sm qty auto-select-number" name="qty[]" id="qty2"
                                                       value="{{$sale_item->quantity??1}}" disabled>
                                                <input type="hidden" name="price[]" id="price" class="price"
                                                       value="{{$sale_item->unit_price* $sale_item->quantity}}">
                                            </td>
                                            <td class="total_price">{{number_format($sale_item->unit_price * $sale_item->quantity,2,'.','')}}</td>
                                            <td>
                                                @if($sale->is_return_received==0)
                                                    <input type="checkbox" {{$sale_item->is_exchange_product == 1?'checked':""}} name="is_exchange_product"
                                                           class="is_exchange_product form-check-input" data-sale-item-id="{{$sale_item->id}}"
                                                           data-sale-id="{{$sale_item->sale_id}}">
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            @else
                                <tr class="no-product">
                                    <td colspan="5" class="text-danger text-center">No Product Selected</td>
                                </tr>
                            @endif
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
                                    <input type="number" class="form-control" name="sub_total" id="sub_total" value="{{number_format($sale->sub_total,2,'.','')??0}}"
                                           readonly disabled>
                                </div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-md-7 text-end">
                                    <label class="col-form-label" for="">Delivery Cost</label>
                                </div>
                                <div class="col-md-5">
                                    <input type="number" class="form-control auto-select-number" name="shipping_cost" id="shipping_cost"
                                           value="{{number_format($sale->shipping_cost,2,'.','')}}" disabled>
                                </div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-md-7 text-end">
                                    <label class="col-form-label" for="">Discount</label>
                                </div>
                                <div class="col-md-5">
                                    <input type="number" class="form-control auto-select-number" name="discount" id="discount"
                                           value="{{number_format($sale->discount,2,'.','')??0}}" disabled>
                                </div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-md-7 text-end">
                                    <label class="col-form-label" for="">Grand Total</label>
                                </div>
                                <div class="col-md-5">
                                    <input type="number" class="form-control" name="grand_total" id="grand_total" value="{{number_format($sale->total,2,'.','')??0}}"
                                           disabled>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{--<div class="card mb-3">
                        <div class="card-header bg-blue-lt">
                            <b>Notes</b>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col">
                                    <label class="form-label text-blue" for="user_note">Customer Note</label>
                                    <textarea name="user_note" id="user_note" class="form-control">{{$sale->user_note??null}}</textarea>
                                </div>
                                <div class="col">
                                    <label class="form-label text-purple" for="staff_note">Staff Note</label>
                                    <textarea name="staff_note" id="staff_note" class="form-control">{{$sale->staff_note??null}}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>--}}
                </div>

                <div class="col-md-5 col-12">
                    <div class="row mb-2">
                        <div class="col">
                            <h6 class="mb-0"><span class="badge bg-dark">{{$sale->get_store->name}}</span> Order ID: #{{$sale->invoice_no}}</h6>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col">
                            <label class="form-label required" for="price">Order Date</label>
                            <input type="text" class="form-control" name="order_date" id="order_date" autocomplete="off"
                                   value="{{date('d-m-Y',strtotime($sale->date))??null}}" required disabled>
                        </div>

                        <div class="col">
                            <label class="form-label" for="price">Invoice Number <span class="text-muted">(optional)</span></label>
                            <input type="text" class="form-control" name="custom_invoice_no" value="{{$sale->custom_invoice_no??null}}" disabled>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col">
                            <label class="form-label required" for="name">Customer Name</label>
                            <input type="text" class="form-control" name="name" id="name" autocomplete="off"
                                   value="{{$sale->customer_name ?? ''}}" required disabled>
                        </div>

                        <div class="col">
                            <label class="form-label required" for="phone">Customer Phone</label>
                            <input type="text" class="form-control" name="phone" id="phone" value="{{$sale->customer_phone ?? ''}}"
                                   required disabled>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col">
                            <label class="form-label required" for="address">Customer Address</label>
                            <textarea name="address" id="address" class="form-control"
                                      required disabled>{{$sale->customer_address ?? ''}}</textarea>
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
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label" for="courier_id">Courier</label>
                            <select name="courier_id" id="courier_id" class="form-select">
                                <option value="">Select Courier</option>
                                @foreach($couriers as $courier)
                                    <option value="{{$courier->id}}" {{$sale->courier_id==$courier->id?"selected":""}}>{{$courier->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col mb-3">
                            <label class="form-label" for="status">Order Status</label>
                            @if($sale->status == 0)
                                <a href="{{route('sale.status',[$sale->id,1])}}" class="form-control bg-info text-white">Packaging Done</a>
                            @else
                                <select name="status" id="status" class="form-control" disabled>
                                    <option value="0" {{$sale->status == 0?"selected":""}}>Pending</option>
                                    <option value="1" {{$sale->status == 1?"selected":""}}>Packaging Done</option>
                                    <option value="2" {{$sale->status == 2?"selected":""}}>On Delivery</option>
                                    <option value="3" {{$sale->status == 3?"selected":""}}>Delivered</option>
                                    <option value="4" {{$sale->status == 4?"selected":""}}>Return</option>
                                    <option value="5" {{$sale->status == 5?"selected":""}}>Partial Delivered</option>
                                    <option value="6" {{$sale->status == 6?"selected":""}}>Exchange</option>
                                </select>
                            @endif
                        </div>
                        {{--<div class="col mb-3">
                            <label class="form-label" for="is_paid">Payment Status</label>
                            <select name="is_paid" id="is_paid" class="form-control" disabled>
                                <option value="0" {{$sale->is_paid == 0?"selected":""}}>Unpaid</option>
                                <option value="1" {{$sale->is_paid == 1?"selected":""}}>Paid</option>
                            </select>
                        </div>--}}
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/toastr/toastr.min.js')}}"></script>
    <script>
        $('.select2').select2();
        $('#sku_scan').focus();

        $(document).on('change', '#courier_id', function () {
            var CSRF_TOKEN = `{{csrf_token()}}`;
            $.ajax({
                url: '{{route('sale.courier.store')}}',
                type: 'POST',
                data: {_token: CSRF_TOKEN, sale_id: $('#sale_id').val(), courier_id: $(this).val()},
                success: function (data) {
                    if (data == 'success') {
                        toastr.options = {
                            "positionClass": "toast-bottom-right"
                        };
                        toastr.success("Courier Added Successfully");
                    } else {
                        toastr.options = {
                            "positionClass": "toast-bottom-right"
                        };
                        toastr.error("Something went wrong!");
                    }
                }
            });
        });

        $(document).on('click', '.is_exchange_product', function () {
            var CSRF_TOKEN = `{{csrf_token()}}`;

            if ($(this).is(':checked')) {
                $.ajax({
                    url: '{{route('sale.exchange.product.mark')}}',
                    type: 'POST',
                    data: {_token: CSRF_TOKEN, sale_id: $(this).data('sale-id'), sale_item_id: $(this).data('sale-item-id'), is_checked: 1},
                    success: function (data) {
                        if (data == 'success') {
                            toastr.options = {
                                "positionClass": "toast-bottom-right"
                            };
                            toastr.success("Product marked for return");
                        } else {
                            toastr.options = {
                                "positionClass": "toast-bottom-right"
                            };
                            toastr.error("Something went wrong!");
                        }
                    }
                });
            } else {
                $.ajax({
                    url: '{{route('sale.exchange.product.mark')}}',
                    type: 'POST',
                    data: {_token: CSRF_TOKEN, sale_id: $(this).data('sale-id'), sale_item_id: $(this).data('sale-item-id'), is_checked: 0},
                    success: function (data) {
                        if (data == 'success') {
                            toastr.options = {
                                "positionClass": "toast-bottom-right"
                            };
                            toastr.success("Product unmarked for return");
                        } else {
                            toastr.options = {
                                "positionClass": "toast-bottom-right"
                            };
                            toastr.error("Something went wrong!");
                        }
                    }
                });
            }
        });

        @if(session()->has('sku_scan_success'))
            toastr.options = {
            "positionClass": "toast-bottom-right"
        };
        toastr.success("{{ session('sku_scan_success') }}");
        @endif

            @if(session()->has('sku_scan_error'))
            toastr.options = {
            "positionClass": "toast-bottom-right"
        };
        toastr.error("{{ session('sku_scan_error') }}");
        @endif

    </script>
@endsection


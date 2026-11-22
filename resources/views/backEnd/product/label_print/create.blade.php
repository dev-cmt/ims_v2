@extends('backEnd.layouts.master')
@section('title') Label Print @endsection

@section('css')
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
@endsection
@php
    $products = $data['products'] ?? 0;
@endphp
@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Label Print
            </div>
            {{-- <div class="prism-toggle">
                 <a href="{{ route('product.index') }}" class="btn btn-sm btn-danger"><i class="ti ti-chevron-left"></i> Back</a>
             </div>--}}
        </div>
        <div class="card-body">
            <form action="{{ route('admin.product.label.print') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="sku" id="sku">
                <div class="col-md-12">
                    <div class="row">
                        <div class="col-12">
                            <div class="input-group input-group-sm mb-3">
                                <select class="form-select select2" name="product" id="product" required>
                                    <option value="">--Select Product--</option>
                                    @foreach($products as $product)
                                        <option value="{{$product['id']}}" data-sku="{{$product['sku']}}">{{$product['name']}}({{$product['available_stock']}}pc)</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label" for="number_of_labels">Number Of Labels</label>
                                <input type="number" class="form-control" name="number_of_labels" id="number_of_labels" min="1" value="1" required>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-success m-1" id="submit_btn">Print</button>
            </form>
        </div>
    </div>

@endsection

@section('js')
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>

    <script type="text/javascript">
        $(document).ready(function () {
            $('.select2').select2();

            $("#product").on('change', function () {
                $('#sku').val($(this).find(":selected").data('sku'));
            });

            $("#submit_btn").on('click', function () {
                var CSRF = `{{csrf_token()}}`;
                $.ajax({
                    type: "POST",
                    url: `{{route('admin.product.label.print')}}`,
                    data: {_token: CSRF, id: $('#product').find(":selected").val(), sku: $('#sku').val(), number_of_labels: $('#number_of_labels').val()},
                    success: function (data) {
                        newWin = window.open("");
                        newWin.document.write(data);
                        newWin.document.close();
                    }
                });
            });
        });
    </script>

@endsection

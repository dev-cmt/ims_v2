@extends('backEnd.layouts.master')
@section('title') Stores @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Store List
            </div>
            <div class="prism-toggle">
                <a href="{{route('store.create')}}" class="btn btn-sm btn-success-gradient">Add Store</a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap align-top" style="width:100%">
                    <thead>
                    <tr>
                        <th width="1%">SL</th>
                        <th>Store Info</th>
                        <th>Contact Info</th>
                        {{-- <th>Products</th>
                        <th>Attributes</th> --}}
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($stores)>0)
                        @foreach ($stores as $key => $item)
                            <tr>
                                <td width="1%">{{ $i++ }}</td>
                                <td>
                                    <img style="height: 40px;margin-bottom: 5px;background: #f0f0f0; border-radius: 5px" src="{{asset($item->logo)}}" alt="">
                                    <br>
                                    <span class="badge {{$item->color}}">{{ $item->name }}</span><br>
                                    <span class="">
                                        <b>Store ID - </b><span>{{ $item->id }}</span>
                                    </span>
                                    <br>
                                    <b>{{ $item->get_store_type->name }}</b>
                                    <br>
                                    <br>
                                    <span class="">
                                        <b>Base URL - </b><span>{{ $item->base_url }}</span><br>
                                        <b>Invoice Prefix: </b> {{ $item->invoice_prefix }}
                                    </span>
                                </td>

                                <td>
                                    <span class="">
                                        <b>Phone - </b><span>{{ $item->phone }}</span>
                                    </span>
                                    <br>
                                    <span class="">
                                        <b>Contact Person - </b><span>{{ $item->contact_person }}</span>
                                    </span>
                                    <br>
                                    <span class="">
                                        <b>Address - </b><span>{{ $item->address }}</span>
                                    </span>
                                </td>
                                {{--<td>
                                    <span class="">
                                        <b>Categories - </b><span>{{ $item->ep_categories }}</span>
                                    </span>
                                    <br>
                                    <span class="">
                                        <b>Products - </b><span>{{ $item->ep_products }}</span>
                                    </span>
                                    <br>
                                    <span class="">
                                        <b>Attributes - </b><span>{{ $item->ep_attributes }}</span>
                                    </span>
                                </td>--}}

                                <td>
                                    @if($item->status == 1)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>
                                <td width="1%">
                                    <a href="{{route('store.couriers',$item->id)}}" class="badge bg-primary w-100 mb-1">Couriers</a><br>
                                    <a href="{{route('store.marketplace',$item->id)}}" class="badge bg-success w-100 mb-1">Marketplace</a><br>
                                    <a href="{{route('store.edit',$item->id)}}" class="badge bg-info w-100 mb-1">Edit</a><br>
                                    <a href="javascript:void(0);" onclick="deleteForm({{ $item->id }})" class="badge bg-danger w-100 mb-1">Delete</a>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="7" class="text-danger text-center">No Data Available!</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
            {{$stores->links('backEnd.includes.paginate')}}
        </div>
    </div>
@endsection

@section('js')
    <!-- Sweetalerts JS -->
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
@endsection


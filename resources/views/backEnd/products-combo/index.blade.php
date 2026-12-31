@extends('backEnd.layouts.master')

@section('title')
    Products Combo
@endsection

@section('css')
    <link rel="stylesheet" href="{{asset('backEnd/assets/vendor/summernote/css/summernote-bs4.css')}}">
    <style>
        .free-shipping-toggle, .combo-show-toggle { width: 2.5rem; height: 1.25rem; cursor: pointer; }
    </style>
@endsection

@section('js')
<script>
    document.addEventListener('change', function (e) {
        var toggle = e.target.closest('.free-shipping-toggle, .combo-show-toggle');
        if (!toggle) return;

        var field = toggle.dataset.field;
        var checked = toggle.checked;
        toggle.disabled = true;
        fetch(toggle.dataset.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ [field]: checked ? 1 : 0 })
        }).then(function (response) {
            if (!response.ok) throw new Error('Unable to update free shipping');
            return response.json();
        }).then(function (data) {
            toggle.checked = data[field];
        }).catch(function () {
            toggle.checked = !checked;
            alert((field === 'is_combo_show' ? 'Combo visibility' : 'Free shipping') + ' update failed.');
        }).finally(function () {
            toggle.disabled = false;
        });
    });
</script>
@endsection

@section('body')
<div class="card custom-card">
    <div class="card-header justify-content-between">
        <div class="card-title">Product-combo List</div>
        <div>
            <a href="{{ route('combo-product.create') }}" class="btn btn-sm btn-success-gradient">Add Product-combo</a>
        </div>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                <tr>
                    <th>SL.</th>
                    <th>Image</th>
                    <th>Product Name</th>
                    <th>Category Name</th>
                    <th>SKU</th>
                    <th>Price</th>
                    <th>Sale Price</th>
                    <th>Free Shipping</th>
                    <th>Show Combo</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @php($i=1)
                @if($data->count() > 0)
                    @foreach($data as $item)
                        <tr>
                            <td>{{$i++}}</td>
                            <td>
                                <img src="{{ $item->image ? asset($item->image) : asset('backEnd/assets/images/no_image.png') }}"
                                     alt="{{ $item->name }}" style="width:50px; height:auto; border-radius:3px;">
                            </td>
                            <td>{{$item->name}}
                                @if($item->get_combo_products->count())
                                    <br>
                                    <small class="text-muted">
                                        @foreach ($item->get_combo_products as $combo)
                                            <i class='bx bx-right-arrow-alt'></i> {{ $combo->product->name ?? '' }} <br>
                                        @endforeach
                                    </small>
                                @endif
                            </td>
                            <td>
                                @php($categories = $item->categories_list)
                                @forelse($categories as $category)
                                    <span class="badge bg-secondary-transparent">{{ $category->name }}</span>
                                @empty
                                    <span class="text-muted">N/A</span>
                                @endforelse
                            </td>
                            <td>{{$item->sku}}</td>
                            <td>{{ $settings->currency_sign }} {{$item->regular_price}}</td>
                            <td>{{ $settings->currency_sign }} {{$item->sale_price}}</td>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input free-shipping-toggle"
                                       data-field="free_shipping"
                                       data-url="{{ route('product.free_shipping.toggle', $item->id) }}"
                                       {{ $item->free_shipping ? 'checked' : '' }}
                                       aria-label="Toggle free shipping for {{ $item->name }}">
                            </td>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input combo-show-toggle"
                                       data-field="is_combo_show"
                                       data-url="{{ route('product.is_combo_show.toggle', $item->id) }}"
                                       {{ $item->is_combo_show ? 'checked' : '' }}
                                       aria-label="Toggle combo visibility for {{ $item->name }}">
                            </td>
                            <td>
                                @if($item->status == 1)
                                    <span class="badge bg-success">Published</span>
                                @else
                                    <span class="badge bg-danger">Unpublished</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{route('combo-product.edit', $item->id)}}" class="btn btn-outline-secondary btn-sm">
                                    <i class="ti ti-edit"></i>
                                </a>
                                <a href="{{route('combo-product.delete', $item->id) }}" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are You Sure To Delete This?')"><i class="ti ti-trash"></i></a>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="12" class="text-center text-danger font-weight-bold">No Data Found!</td>
                    </tr>
                @endif
                </tbody>
            </table>
            <div class="mt-3">
                {{$data->links()}}
            </div>
        </div>
    </div>
</div>
@endsection

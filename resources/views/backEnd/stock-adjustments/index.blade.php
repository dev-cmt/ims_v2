{{-- index.blade.php --}}
@extends('backEnd.layouts.master')
@section('title') Stock Adjustments @endsection

@section('css')
<link href="{{ asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet"/>
@endsection

@section('body')
<div class="card custom-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Stock Adjustments</h5>
        {{-- Search Input --}}
        <div class="d-flex">
            <input type="text" id="tableSearch" class="form-control form-control-sm w-100 w-md-25 mx-2" placeholder="Search table...">
            <a href="{{ route('stock-adjustments.create') }}" class="btn btn-primary btn-sm" style="width:204px">
                <i class="ri-file-list-3-line"></i> Add Adjustments
            </a>
        </div>
    </div>

    <div class="card-body">


        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover table-bordered" id="adjustments_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date & Time</th>
                        <th>Product</th>
                        <th>Variant</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Reason</th>
                        <th>Created By</th>
                        {{-- <th>Action</th> --}}
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $index => $adjustment)
                        <tr id="adjustment-row-{{ $adjustment->id }}">
                            <td>{{ ($adjustments->currentPage() - 1) * $adjustments->perPage() + $index + 1 }}</td>
                            <td>{{ $adjustment->created_at->format('d-m-Y h:i A') }}</td>
                            <td>
                                <strong>{{ $adjustment->product->sku ?? '-' }}</strong><br>
                                <small>{{ $adjustment->product->name ?? '-' }}</small>
                            </td>
                            <td>
                                @if($adjustment->variant)
                                    <small class="variant-info">{{ $adjustment->variant->getAttributeNames() }}</small><br>
                                    <small>{{ $adjustment->variant->variant_sku }}</small>
                                @else
                                    <span class="text-muted">Regular</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $adjustment->type == 'IN' ? 'success' : 'danger' }}">
                                    {{ $adjustment->type }}
                                </span>
                            </td>
                            <td>{{ number_format($adjustment->quantity) }}</td>
                            <td>{{ $adjustment->reason }}</td>
                            <td>{{ $adjustment->creator->name ?? '-' }}</td>
                            {{-- <td>
                                <button type="button" class="btn btn-danger btn-sm delete-adjustment"
                                        data-id="{{ $adjustment->id }}"
                                        data-product="{{ $adjustment->product->name ?? 'N/A' }}">
                                    <i class="ri-delete-bin-5-line"></i>
                                </button>
                            </td> --}}
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center empty-table">
                                <i class="ri-inbox-line" style="font-size: 48px; color: #adb5bd;"></i>
                                <p class="mt-2">No stock adjustments found.</p>
                                <a href="{{ route('stock-adjustments.create') }}" class="btn btn-primary btn-sm mt-2">
                                    <i class="ri-add-line"></i> Add Adjustments
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $adjustments->links() }}
        </div>
    </div>
</div>
@endsection

@section('js')
<script src="{{ asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script>
$(document).ready(function(){

    // --- Table search ---
    $('#tableSearch').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('#adjustments_table tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().includes(value));
        });
    });

    // --- Delete Adjustment ---
    $(document).on('click', '.delete-adjustment', function(){
        const id = $(this).data('id');
        const product = $(this).data('product');

        Swal.fire({
            title: 'Are you sure?',
            text: `Delete stock adjustment for "${product}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if(result.isConfirmed){
                $.ajax({
                    url: '{{ route("stock-adjustments.destroy", "") }}/' + id,
                    type: 'DELETE',
                    data: {_token: '{{ csrf_token() }}'},
                    success: function(res){
                        if(res.status === 'success'){
                            $('#adjustment-row-' + id).remove();
                            Swal.fire('Deleted!', res.message, 'success');
                        } else {
                            Swal.fire('Error!', res.message || 'Failed to delete.', 'error');
                        }
                    },
                    error: function(xhr){
                        Swal.fire('Error!', xhr.responseJSON?.message || 'Something went wrong.', 'error');
                    }
                });
            }
        });
    });

});
</script>
@endsection

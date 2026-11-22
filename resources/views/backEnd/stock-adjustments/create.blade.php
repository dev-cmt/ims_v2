{{-- resources/views/backEnd/stock-adjustments/create.blade.php --}}
@extends('backEnd.layouts.master')
@section('title', 'Create Stock Adjustments')

@section('css')
<link rel="stylesheet" href="{{ asset('backEnd/assets/libs/select2/select2.min.css') }}">
@endsection

@section('body')
<div>
    <div class="card my-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                <span class="avatar avatar-sm bg-primary-transparent">
                    <i class="ri-add-line fs-5"></i>
                </span>
                <div>
                    <h6 class="mb-0">Add products</h6>
                </div>
            </div>
            <div>
                <select id="product_select" class="form-select select2">
                    <option value="">Search and select a product</option>
                    @foreach($products ?? [] as $product)
                        <option value="{{ $product->id }}">
                            {{ $product->sku ?: 'No SKU' }} - {{ $product->name }} (Stock: {{ $product->available_stock }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-transparent border-0 d-flex justify-content-between align-items-center py-3 px-4">
            <div>
                <h6 class="mb-1">Adjustment items</h6>
                <small class="text-muted">Choose IN to add stock or OUT to remove stock.</small>
            </div>
            <button id="save_adjustments" class="btn btn-primary">
                <i class="ri-save-line me-1"></i> Save adjustments
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="adjustments_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Variant</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="adjustments_body">
                    <tr id="empty_row">
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="ri-inbox-line d-block fs-2 mb-2"></i>
                            No products added yet. Select a product above to begin.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-transparent border-0 text-muted small px-4 py-3">
            <i class="ri-information-line me-1"></i>
            Stock is updated using purchase-item sell priority.
        </div>
    </div>
</div>
@endsection

@section('js')
<script src="{{ asset('backEnd/assets/libs/select2/select2.min.js') }}"></script>
<script>
$(function(){

    // Initialize Select2
    $('.select2').select2({ width: '100%' });

    // Show/hide empty row
    const toggleEmptyRow = () => {
        $('#empty_row').toggle($('#adjustments_body tr.adjustment-item').length === 0);
        $('#selected_count').text($('#adjustments_body tr.adjustment-item').length);
    };

    // --- Add product ---
    $('#product_select').change(function(){
        const productId = $(this).val();
        if(!productId) return;
        if($('tr[data-product-id="'+productId+'"]').length) {
            alert('Product already added!');
            $(this).val('').trigger('change');
            return;
        }

        $.post('{{ route("stock.adjustment.ajax.product") }}', {
            _token: '{{ csrf_token() }}',
            product_id: productId
        }, function(res){
            if(res.success && res.html){
                $('#empty_row').hide();
                $('#adjustments_body').append(res.html);
                $('#product_select').val('').trigger('change');

                // Re-index
                $('#adjustments_body tr.adjustment-item').each((i,row)=> $(row).find('.row-index').text(i+1));
                toggleEmptyRow();
            }
        }).fail(function () {
            alert('Unable to load this product.');
        });
    });

    // --- Remove row ---
    $(document).on('click','.remove-row', function(){
        $(this).closest('tr').remove();
        $('#adjustments_body tr.adjustment-item').each((i,row)=> $(row).find('.row-index').text(i+1));
        toggleEmptyRow();
    });

    // --- Save adjustments ---
    $('#save_adjustments').click(function(){
        let adjustments = [];
        $('#adjustments_body tr.adjustment-item').each(function(){
            const row = $(this);
            const product_id = row.data('product-id');
            const variant_id = row.find('select[name*="[variant_id]"]').val() || null;
            const type = row.find('select[name*="[type]"]').val();
            const quantity = parseInt(row.find('input[name*="[quantity]"]').val() || 0);
            const reason = row.find('input[name*="[reason]"]').val() || 'Stock Adjustment';

            if(quantity <= 0) return alert('Quantity must be greater than 0') && false;

            adjustments.push({ product_id, variant_id, type, quantity, reason });
        });

        if(!adjustments.length) return alert('No products added!');

        $.post('{{ route("stock-adjustments.store") }}', {
            _token: '{{ csrf_token() }}',
            adjustments
        }, function(res){
            if(res.status === 'success') {
                alert(res.message);
                window.location.href = res.redirect;
            } else {
                alert(res.message || 'Failed to save adjustments.');
            }
        }).fail(xhr=>alert(xhr.responseJSON?.message || 'Error occurred!'));
    });

    toggleEmptyRow();
});
</script>
@endsection

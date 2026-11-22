@extends('backEnd.layouts.master')
@section('title', 'Shipping Methods')

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css') }}">
@endsection

@section('body')
    <!-- Page Header -->
    <div class="d-md-flex d-block align-items-center justify-content-between mt-4 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0">Shipping Methods</h1>
        <div class="ms-md-1 ms-0">
            <nav>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="javascript:void(0);">Settings</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Shipping Methods</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card custom-card">
        <div class="card-body">
            <form action="{{ route('shipping_methods.index') }}" method="GET">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <label class="form-label mb-1 fs-13 text-muted">Filter by Store</label>
                        <select name="store_id" class="form-select">
                            <option value="">-- All (Stores & Global) --</option>
                            <option value="global" {{ request('store_id') === 'global' ? 'selected' : '' }}>Global (No Store)</option>
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}" {{ request('store_id') == $store->id ? 'selected' : '' }}>
                                    {{ $store->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1 fs-13 text-muted">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1 fs-13 text-muted">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search name or type..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2 d-flex align-items-end mt-4">
                        <button type="submit" class="btn btn-primary me-2"><i class="ri-search-line me-1"></i> Filter</button>
                        <a href="{{ route('shipping_methods.index') }}" class="btn btn-light"><i class="ri-refresh-line"></i></a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Shipping Method List
            </div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">
                    <i class="ri-add-line me-1 align-middle"></i> Add Shipping Method
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap table-hover" style="width:100%">
                    <thead>
                    <tr>
                        <th style="width: 60px;">SL</th>
                        <th>Store</th>
                        <th>Type / Identifier</th>
                        <th>Method Name</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th style="width: 100px;">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @if(count($shippingMethods) > 0)
                        @foreach ($shippingMethods as $key => $item)
                            <tr>
                                <td>{{ $shippingMethods->firstItem() ? ($shippingMethods->firstItem() + $key) : ($key + 1) }}</td>
                                <td>
                                    @if($item->store)
                                        <span class="badge bg-primary-transparent"><i class="ri-store-2-line me-1"></i>{{ $item->store->name }}</span>
                                    @else
                                        <span class="badge bg-info-transparent"><i class="ri-global-line me-1"></i>Global (All Stores)</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->type)
                                        <span class="badge bg-secondary-transparent font-monospace">{{ $item->type }}</span>
                                    @else
                                        <span class="text-muted fs-12">N/A</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $item->name }}</td>
                                <td>
                                    <span class="fw-bold text-success">৳ {{ number_format($item->amount, 2) }}</span>
                                </td>
                                <td>
                                    @if($item->status == 1)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="hstack gap-2 flex-wrap">
                                        <a href="javascript:void(0);"
                                           class="text-info fs-15 lh-1 edit-btn"
                                           data-id="{{ $item->id }}"
                                           data-name="{{ $item->name }}"
                                           data-store_id="{{ $item->store_id ?? '' }}"
                                           data-type="{{ $item->type ?? '' }}"
                                           data-amount="{{ $item->amount }}"
                                           data-status="{{ $item->status }}"
                                           title="Edit">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <a href="javascript:void(0);"
                                           onclick="deleteShippingMethod({{ $item->id }})"
                                           class="text-danger fs-15 lh-1"
                                           title="Delete">
                                            <i class="ri-delete-bin-5-line"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="7" class="text-danger text-center py-4">
                                <i class="ri-information-line fs-20 d-block mb-1"></i>
                                No Shipping Methods Found!
                            </td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $shippingMethods->links() }}
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div class="modal fade modal-md" id="add_modal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addModalLabel">Add Shipping Method</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="store_form">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="store_id" class="form-label">Store</label>
                                <select class="form-select" name="store_id" id="store_id">
                                    <option value="">-- Global (Applies to all stores) --</option>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                                <span class="text-danger error-msg store_id_error"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="type" class="form-label">Type / Key Code</label>
                                <input type="text" class="form-control" name="type" id="type" list="type_options" placeholder="e.g., inside_dhaka, outside_dhaka, express">
                                <datalist id="type_options">
                                    <option value="inside_dhaka">Inside Dhaka</option>
                                    <option value="outside_dhaka">Outside Dhaka</option>
                                    <option value="sub_dhaka">Sub Dhaka</option>
                                    <option value="express">Express Delivery</option>
                                    <option value="free_shipping">Free Shipping</option>
                                </datalist>
                                <span class="text-muted fs-11">Unique identifier used for store checkout logic</span>
                                <span class="text-danger error-msg type_error d-block"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="name" class="form-label">Method Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" id="name" placeholder="e.g. Inside Dhaka Delivery" required>
                                <span class="text-danger error-msg name_error"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="amount" class="form-label">Shipping Cost / Amount <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" min="0" class="form-control" name="amount" id="amount" placeholder="0.00" value="0.00" required>
                                </div>
                                <span class="text-danger error-msg amount_error"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" id="status" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <span class="text-danger error-msg status_error"></span>
                            </div>
                        </div>

                        <div class="modal-footer px-0 pb-0 mt-3">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-success" id="btn_save">Save Method</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade modal-md" id="edit_modal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Shipping Method</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="edit_form">
                        @csrf
                        <input type="hidden" name="id" id="id_e">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="store_id_e" class="form-label">Store</label>
                                <select class="form-select" name="store_id" id="store_id_e">
                                    <option value="">-- Global (Applies to all stores) --</option>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                                <span class="text-danger uerror-msg store_id_uerror"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="type_e" class="form-label">Type / Key Code</label>
                                <input type="text" class="form-control" name="type" id="type_e" list="type_options" placeholder="e.g., inside_dhaka, outside_dhaka, express">
                                <span class="text-muted fs-11">Unique identifier used for store checkout logic</span>
                                <span class="text-danger uerror-msg type_uerror d-block"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="name_e" class="form-label">Method Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" id="name_e" placeholder="e.g. Inside Dhaka Delivery" required>
                                <span class="text-danger uerror-msg name_uerror"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="amount_e" class="form-label">Shipping Cost / Amount <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">৳</span>
                                    <input type="number" step="0.01" min="0" class="form-control" name="amount" id="amount_e" placeholder="0.00" required>
                                </div>
                                <span class="text-danger uerror-msg amount_uerror"></span>
                            </div>

                            <div class="col-md-12">
                                <label for="status_e" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" name="status" id="status_e" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <span class="text-danger uerror-msg status_uerror"></span>
                            </div>
                        </div>

                        <div class="modal-footer px-0 pb-0 mt-3">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary" id="btn_update">Update Method</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
    <!-- Sweetalerts JS -->
    <script src="{{ asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>

    <script>
        $(document).ready(function () {
            // Add shipping method form submission
            $("#store_form").on('submit', function (e) {
                e.preventDefault();
                var $btn = $("#btn_save");
                $btn.prop('disabled', true).text('Saving...');

                $.ajax({
                    url: "{{ route('shipping_method.store') }}",
                    type: "POST",
                    data: $("#store_form").serialize(),
                    beforeSend: function () {
                        $(document).find('span.error-msg').text('');
                    },
                    success: function (response) {
                        $btn.prop('disabled', false).text('Save Method');
                        if (response.res_status === 0) {
                            $.each(response.error, function (prefix, val) {
                                $('span.' + prefix + '_error').text(val[0]);
                            });
                        } else {
                            $('#add_modal').modal('hide');
                            $("#store_form")[0].reset();
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: response.message || 'Shipping Method added successfully',
                                showConfirmButton: false,
                                timer: 1200
                            });
                        }
                    },
                    error: function (xhr) {
                        $btn.prop('disabled', false).text('Save Method');
                        if (xhr.status === 422) {
                            var errors = xhr.responseJSON.errors;
                            $.each(errors, function (key, val) {
                                $('span.' + key + '_error').text(val[0]);
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Something went wrong!',
                                text: xhr.responseJSON?.message || 'Server error occurred.'
                            });
                        }
                    }
                });
            });

            // Edit button click event
            $(document).on('click', '.edit-btn', function () {
                var id = $(this).data('id');
                var name = $(this).data('name');
                var storeId = $(this).data('store_id');
                var type = $(this).data('type');
                var amount = $(this).data('amount');
                var status = $(this).data('status');

                $('#id_e').val(id);
                $('#name_e').val(name);
                $('#store_id_e').val(storeId !== undefined ? storeId : '');
                $('#type_e').val(type || '');
                $('#amount_e').val(amount);
                $('#status_e').val(status);

                $('span.uerror-msg').text('');
                $('#edit_modal').modal('show');
            });

            // Update shipping method form submission
            $("#edit_form").on('submit', function (e) {
                e.preventDefault();
                var $btn = $("#btn_update");
                $btn.prop('disabled', true).text('Updating...');

                $.ajax({
                    url: "{{ route('shipping_method.update') }}",
                    type: "POST",
                    data: $("#edit_form").serialize(),
                    beforeSend: function () {
                        $(document).find('span.uerror-msg').text('');
                    },
                    success: function (response) {
                        $btn.prop('disabled', false).text('Update Method');
                        if (response.res_status === 0) {
                            $.each(response.error, function (prefix, val) {
                                $('span.' + prefix + '_uerror').text(val[0]);
                            });
                        } else {
                            $('#edit_modal').modal('hide');
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: response.message || 'Shipping Method updated successfully',
                                showConfirmButton: false,
                                timer: 1200
                            });
                        }
                    },
                    error: function (xhr) {
                        $btn.prop('disabled', false).text('Update Method');
                        if (xhr.status === 422) {
                            var errors = xhr.responseJSON.errors;
                            $.each(errors, function (key, val) {
                                $('span.' + key + '_uerror').text(val[0]);
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Something went wrong!',
                                text: xhr.responseJSON?.message || 'Server error occurred.'
                            });
                        }
                    }
                });
            });
        });

        // Delete shipping method handler
        function deleteShippingMethod(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to delete this shipping method!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('shipping_method.delete') }}",
                        type: "GET",
                        data: { id: id },
                        success: function (response) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: response.message || 'Shipping Method deleted successfully',
                                showConfirmButton: false,
                                timer: 1200
                            });
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Delete Failed',
                                text: xhr.responseJSON?.message || 'Could not delete shipping method.'
                            });
                        }
                    });
                }
            });
        }
    </script>
@endsection

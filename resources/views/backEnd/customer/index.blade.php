@extends('backEnd.layouts.master')
@section('title') Customers @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">

    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Customer List
            </div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add Customer</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Stores</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Trade License</th>
                        <th>Type</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($customers)>0)
                        @foreach ($customers as $key => $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>
                                    <span class="badge bg-dark-gradient">{{ $item->get_store->name ?? 'N/A' }}</span>
                                </td>
                                <td>{{ $item->name }}</td>
                                <td>{{ $item->email }}</td>
                                <td>{{ $item->phone }}</td>
                                <td>{{ $item->trade_license ?? '-' }}</td>
                                <td>
                                    @if($item->is_wholesale)
                                        <span class="badge bg-warning text-dark"><i class="ti ti-building-store"></i> Wholesale</span>
                                    @else
                                        <span class="badge bg-light text-muted">Retail</span>
                                    @endif
                                </td>
                                <td>{{ $item->balance }}</td>
                                <td>
                                    @if($item->status == 1)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="hstack gap-2 flex-wrap">
                                        <a href="javascript:void(0);" class="text-info fs-14 lh-1 edit-btn" data-id="{{$item->id}}" data-name="{{$item->name}}"
                                           data-email="{{$item->email}}" data-status="{{$item->status}}" data-phone="{{$item->phone}}"
                                           data-balance="{{$item->balance}}" data-trade-license="{{$item->trade_license}}" data-is-wholesale="{{$item->is_wholesale}}"
                                           data-address="{{$item->address}}" data-store="{{$item->store_id}}">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <a href="javascript:void(0);" onclick="deleteForm({{ $item->id }})" class="text-danger fs-14 lh-1"><i
                                                class="ri-delete-bin-5-line"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="10" class="text-danger text-center">No Data Available!</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
            {{$customers->links('backEnd.includes.paginate')}}
        </div>
    </div>


    <!-- add Modal -->
    <div class="modal fade" id="add_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="add_form">
                        @csrf
                        <div class="mb-3">
                            <label for="store">Store <span class="text-danger">*</span></label>
                            <select class="form-select select2_add_modal" name="store">
                                <option value="">--Select Store--</option>
                                @foreach ($stores as $key => $store)
                                    <option value="{{ $key }}">{{ $store }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" placeholder="name">
                            <label for="name">Name <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg name_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="email" placeholder="Email">
                            <label for="email">Email</label>
                            <span class="text-danger error-msg email_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="phone" placeholder="Phone">
                            <label for="phone">Phone <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg phone_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="trade_license" placeholder="Trade License">
                            <label for="trade_license">Trade License</label>
                            <span class="text-danger error-msg trade_license_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <textarea class="form-control" name="address" placeholder="Address" style="height: 70px;"></textarea>
                            <label for="address">Address</label>
                            <span class="text-danger error-msg address_error"></span>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_wholesale" value="1" id="is_wholesale_add">
                            <label class="form-check-label fw-semibold text-warning" for="is_wholesale_add"><i class="ti ti-building-store me-1"></i>Is Wholesale Customer</label>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="balance" placeholder="Balance" value="0" required>
                            <label for="balance">Balance</label>
                            <span class="text-danger error-msg balance_error"></span>
                        </div>

                        <div class="form-floating mb-4">
                            <select class="form-select" name="status" id="status" aria-label="Floating label select example">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <label for="status">Status <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg status_error"></span>
                        </div>

                        <button type="submit" class="btn btn-success m-1">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <!-- Edit Modal -->
    <div class="modal fade" id="edit_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Edit Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="edit-form" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="id" id="id_e">

                        <div class="mb-3">
                            <label for="store">Store <span class="text-danger">*</span></label>
                            <select class="form-select select2_edit_modal" name="store" id="store_e">
                                <option value="">--Select Store--</option>
                                @foreach ($stores as $key => $store)
                                    <option value="{{ $key }}">{{ $store }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" id="name_e" placeholder="name">
                            <label for="name_e">Name <span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg name_uerror"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="email" id="email_e" placeholder="Contact Person">
                            <label for="email_e">Email</label>
                            <span class="text-danger error-msg email_uerror"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="phone" id="phone_e" placeholder="Phone">
                            <label for="phone_e">Phone <span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg phone_uerror"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="trade_license" id="trade_license_e" placeholder="Trade License">
                            <label for="trade_license_e">Trade License</label>
                            <span class="text-danger uerror-msg trade_license_uerror"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <textarea class="form-control" name="address" id="address_e" placeholder="Address" style="height: 70px;"></textarea>
                            <label for="address_e">Address</label>
                            <span class="text-danger uerror-msg address_uerror"></span>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_wholesale" value="1" id="is_wholesale_e">
                            <label class="form-check-label fw-semibold text-warning" for="is_wholesale_e"><i class="ti ti-building-store me-1"></i>Is Wholesale Customer</label>
                        </div>

                        <div class="form-floating mb-4">
                            <input type="text" class="form-control" name="balance" id="balance_e" placeholder="Balance" value="0" required>
                            <label for="balance_e">Balance</label>
                            <span class="text-danger uerror-msg balance_uerror"></span>
                        </div>

                        <div class="form-floating mb-4">
                            <select class="form-select" name="status" id="status_e" aria-label="Floating label select example">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <label for="status_e">Status <span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg status_uerror"></span>
                        </div>

                        <button type="submit" class="btn btn-success m-1">Update</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('js')
    <!-- Sweetalerts JS -->
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>

    <script>
        $('.select2_add_modal').select2({
            dropdownParent: $("#add_modal"),
            placeholder: "--Select Store--"
        });

        $(document).ready(function () {
            $("#add_modal").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('customer.store') }}",
                    type: "post",
                    data: $("#add_form").serialize(),
                    beforeSend: function () {
                        $(document).find('span.error-msg').text('');
                    },
                    success: function (data) {
                        if (data.res_status == 0) {
                            $.each(data.error, function (prefix, val) {
                                $('span.' + prefix + '_error').text(val[0]);
                            });
                        } else {
                            $('#add_modal').modal('hide');
                            $("#add_form")[0].reset();
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Customer added successfully',
                                showConfirmButton: false,
                                timer: 1000
                            })
                        }
                    }
                })
            });

            $(document).on('click', '.edit-btn', function () {
                $('#id_e').val($(this).data('id'));
                $('#name_e').val($(this).data('name'));
                $('#email_e').val($(this).data('email'));
                $('#phone_e').val($(this).data('phone'));
                $('#trade_license_e').val($(this).data('trade-license') || '');
                $('#address_e').val($(this).data('address') || '');
                $('#is_wholesale_e').prop('checked', $(this).data('is-wholesale') == 1);
                $('#balance_e').val($(this).data('balance'));
                $('#status_e').val($(this).data('status'));

                $('#store_e').val($(this).data('store')).trigger('change');

                $('.select2_edit_modal').select2({
                    dropdownParent: $("#edit_modal"),
                    placeholder: "--Select Store--"
                });


                $('#edit_modal').modal('show');

            });

            $("#edit-form").on('submit', function (e) {
                e.preventDefault();
                var id = $('#id_e').val();
                $.ajax({
                    url: "{{ route('customer.update') }}",
                    type: "post",
                    data: $("#edit-form").serialize(),
                    beforeSend: function () {
                        $(document).find('span.uerror-msg').text('');
                    },
                    success: function (data) {
                        if (data.res_status == 0) {
                            $.each(data.error, function (prefix, val) {
                                $('span.' + prefix + '_uerror').text(val[0]);
                            });
                        } else {
                            $('#edit_modal').modal('hide');
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Customer update successfully',
                                showConfirmButton: false,
                                timer: 1000
                            })
                        }
                    },
                    error: function (data) {
                        console.log(data);
                    }
                })
            });
        });

        function deleteForm(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to be delete this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('customer.delete') }}",
                        type: "GET",
                        data: {id: id},
                        success: function (data) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Customer Delete Successfully',
                                showConfirmButton: false,
                                timer: 1000
                            })
                        },
                        error: function () {
                            alert("Nothing Data");
                        }
                    });
                }
            })
        }
    </script>

@endsection


@extends('backEnd.layouts.master')
@section('title')
    Users
@endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                User List
            </div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add User</button>
            </div>
        </div>
        <div class="card-body">
            <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                <thead>
                <tr>
                    <th>SL</th>
                    <th>Role</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Store</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                @php($i=1)
                @foreach ($users as $key => $item)
                    <tr class="{{ $item->id == 1 ? 'd-none' : '' }}">
                        <td>{{ $i++ }}</td>

                        <td>
                            @if($item->role_id == 1)
                                <span class="badge bg-success">Super Admin</span>
                            @elseif($item->role_id == 2)
                                <span class="badge bg-info">Admin</span>
                            @elseif($item->role_id == 3)
                                <span class="badge bg-primary">Manager</span>
                            @elseif($item->role_id == 4)
                                <span class="badge bg-danger">Employee</span>
                            @endif
                        </td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->email }}</td>
                        <td>{{ $item->phone }}</td>
                        <td>{{ $item->address }}</td>
                        <td>{{ $item->store->name ?? '' }}</td>
                        <td>
                            @if($item->status == 1)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-danger">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="hstack gap-2 flex-wrap">
                                <a href="javascript:void(0);" class="text-info fs-14 lh-1 edit-btn" data-id="{{$item->id}}" data-store_id="{{ $item->store_id }}"
                                   data-role_id="{{$item->role_id}}" data-name="{{$item->name}}"
                                   data-email="{{$item->email}}" data-phone="{{$item->phone}}"
                                   data-address="{{$item->address}}" data-status="{{$item->status}}">
                                    <i class="ri-edit-line"></i>
                                </a>
                                @if($item->id != 1)
                                    <a href="javascript:void(0);" onclick="deleteForm({{ $item->id }})" class="text-danger fs-14 lh-1"><i
                                            class="ri-delete-bin-5-line"></i></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>


    <!-- add Modal -->
    <div class="modal fade" id="add_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="add_form">
                        @csrf
                        <div class="form-floating mb-4">
                            <select class="form-select" name="role_id" id="role_id" aria-label="Floating label select example">
                                <option value="">--Select Role--</option>
                                <option value="1">Super Admin</option>
                                <option value="2">Admin</option>
                                <option value="3">Manager</option>
                                <option value="4">Employee</option>
                            </select>
                            <label for="status">Role <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg role_id_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" placeholder="name">
                            <label for="name">Name <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg name_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="email" placeholder="Email">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg email_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="phone" placeholder="Phone">
                            <label for="phone">Phone </label>
                            <span class="text-danger error-msg phone_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="address" placeholder="Address">
                            <label for="address">Address</label>
                            <span class="text-danger error-msg address_error"></span>
                        </div>

                        <div class="form-floating mb-4">
                            <select class="form-select" name="store_id" id="store_id">
                                <option value="">-- Select Store --</option>
                                @foreach($stores as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}</option>
                                @endforeach
                            </select>
                            <label for="store_id">Store</label>
                            <span class="text-danger error-msg store_id_error"></span>
                        </div>

                        <div class="form-floating mb-4">
                            <input type="password" class="form-control" name="password" placeholder="password">
                            <label for="password">Password <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg password_error"></span>
                        </div>

                        <div class="form-floating mb-4">
                            <select class="form-select" name="status" id="status" aria-label="Floating label select example">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <label for="status">Status <span class="text-danger">*</span></label>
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
                        <div class="form-floating mb-4">
                            <select class="form-select" name="role_id" id="role_id_e" aria-label="Floating label select example">
                                <option value="">--Select Role--</option>
                                <option value="1">Super Admin</option>
                                <option value="2">Admin</option>
                                <option value="3">Manager</option>
                                <option value="4">Employee</option>
                            </select>
                            <label for="status">Role <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg role_id_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" id="name_e" placeholder="name">
                            <label for="name">Name <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg name_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="email" id="email_e" placeholder="Email">
                            <label for="email">Email <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg email_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="phone" id="phone_e" placeholder="Phone">
                            <label for="phone">Phone </label>
                            <span class="text-danger error-msg phone_error"></span>
                        </div>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="address" id="address_e" placeholder="Address">
                            <label for="address">Address</label>
                            <span class="text-danger error-msg address_error"></span>
                        </div>

                        <div class="form-floating mb-4">
                            <select class="form-select" name="store_id" id="store_id_e">
                                <option value="">-- Select Store --</option>
                                @foreach($stores as $store)
                                    <option value="{{ $store->id }}">{{ $store->name }}</option>
                                @endforeach
                            </select>
                            <label for="store_id_e">Store</label>
                        </div>


                        <div class="form-floating mb-4">
                            <select class="form-select" name="status" id="status_e" aria-label="Floating label select example">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <label for="status">Status <span class="text-danger">*</span></label>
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

    <script>
        $(document).ready(function () {
            $("#add_form").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('user.store') }}",
                    type: "post",
                    data: new FormData(this),
                    dataType: 'JSON',
                    contentType: false,
                    cache: false,
                    processData: false,
                    headers: {'X-CSRF-TOKEN': `{{csrf_token()}}`},

                    beforeSend: function () {
                        $(document).find('span.error-msg').text('');
                    },
                    success: function (data) {
                        if (data.res_status == 0) {
                            console.log("Supplier success", data);
                            $.each(data.error, function (prefix, val) {
                                $('span.' + prefix + '_error').text(val[0]);
                            });
                        } else {
                            $('#add_modal').modal('hide');
                            $("#add_form")[0].reset();
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'User create successfully',
                                showConfirmButton: false,
                                timer: 1500
                            })
                        }
                    }
                })
            });

            $(document).on('click', '.edit-btn', function () {
                console.log("this data", $(this).data());

                $('#id_e').val($(this).data('id'));
                $('#store_id_e').val($(this).data('store_id'));
                $('#role_id_e').val($(this).data('role_id'));
                $('#name_e').val($(this).data('name'));
                $('#email_e').val($(this).data('email'));
                $('#phone_e').val($(this).data('phone'));
                $('#address_e').val($(this).data('address'));
                $('#old_avatar_e').val($(this).data('avatar'));
                $('#status_e').val($(this).data('status'));
                $('#edit_modal').modal('show');

            });

            $("#edit-form").on('submit', function (e) {
                e.preventDefault();
                var id = $('#id_e').val();
                $.ajax({
                    url: "{{ route('user.update') }}",
                    type: "post",
                    data: new FormData(this),
                    dataType: 'JSON',
                    contentType: false,
                    cache: false,
                    processData: false,
                    headers: {'X-CSRF-TOKEN': `{{csrf_token()}}`},

                    beforeSend: function () {
                        $(document).find('span.uerror-msg').text('');
                    },
                    success: function (data) {
                        if (data.res_status == 0) {
                            $.each(data.error, function (prefix, val) {
                                $('span.' + prefix + '_error').text(val[0]);
                            });
                        } else {
                            $('#edit_modal').modal('hide');
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'User update successfully',
                                showConfirmButton: false,
                                timer: 1500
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
                        url: "{{ route('user.delete') }}",
                        type: "GET",
                        data: {id: id},
                        success: function (data) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Customer Delete Successfully',
                                showConfirmButton: false,
                                timer: 1500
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

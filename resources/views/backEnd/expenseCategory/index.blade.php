@extends('backEnd.layouts.master')
@section('title') Expense Category @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Expense Category List
            </div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add Expense Category</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($expenseCategories)>0)
                        @foreach ($expenseCategories as $key => $item)
                            <tr>
                                <td>{{ $i++ }}</td>


                                <td>{{ $item->name }}</td>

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
                                          data-status="{{$item->status}}">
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
                            <td colspan="7" class="text-danger text-center">No Data Available!</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- add Modal -->
    <div class="modal fade modal-md" id="add_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add Expense Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="store_form">
                        @csrf
                        <div class="row">
                            <div class="col-md-12">

                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="name" placeholder="name">
                                    <label for="name">Name <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg name_error"></span>
                                </div>


                                <div class="form-floating mb-4">
                                    <select class="form-select" name="status" id="status">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                    <label for="status">Status <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg status_error"></span>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success m-1">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <!-- Edit Modal -->
    <div class="modal fade modal-lg" id="edit_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Edit Expense Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="edit-form">
                        @csrf
                        <div class="row">
                            <div class="col-md-12">
                                <input type="hidden" name="id" id="id_e">

                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="name" id="name_e" placeholder="name">
                                    <label for="name">Name <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg name_uerror"></span>
                                </div>


                                <div class="form-floating mb-4">
                                    <select class="form-select" name="status" id="status_e">
                                        <option value="1">Active</option>
                                        <option value="0">Inactive</option>
                                    </select>
                                    <label for="status_e">Status <span class="text-danger">*</span></label>
                                    <span class="text-danger uerror-msg status_uerror"></span>
                                </div>
                            </div>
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
            $("#add_modal").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('expense_category.store') }}",
                    type: "post",
                    data: $("#store_form").serialize(),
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
                            $("#store_form")[0].reset();
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Expense Category added successfully',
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
                $('#status_e').val($(this).data('status'));
                $('#edit_modal').modal('show');
            });

            $("#edit-form").on('submit', function (e) {
                e.preventDefault();
                var id = $('#id_e').val();
                $.ajax({
                    url: "{{ route('expense_category.update') }}",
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
                                title: 'Expense Category update successfully',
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
                text: "You want to delete this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ route('expense_category.delete') }}",
                        type: "GET",
                        data: {id: id},
                        success: function (data) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Expense Category Delete Successfully',
                                showConfirmButton: false,
                                timer: 1000
                            })
                        },
                        error: function () {
                            console.log(data);
                        }
                    });
                }
            })
        }
    </script>

@endsection


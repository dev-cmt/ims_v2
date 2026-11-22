@extends('backEnd.layouts.master')
@section('title') Couriers @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Courier List
            </div>

            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add Courier</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th width="1%">SL</th>
                        <th>Name</th>
                        <th width="15%">Status</th>
                        {{-- <th width="15%">Action</th> --}}
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($couriers)>0)
                        @foreach ($couriers as $key => $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>
                                    {{$item->name}}
                                </td>
                                <td>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input courier-status-toggle" type="checkbox" id="courier_status_{{ $item->id }}" data-id="{{ $item->id }}" {{ $item->status == 1 ? 'checked' : '' }}>
                                        <label class="form-check-label ms-1" for="courier_status_{{ $item->id }}" id="status_label_{{ $item->id }}">
                                            @if($item->status == 1)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-danger">Inactive</span>
                                            @endif
                                        </label>
                                    </div>
                                </td>
                                {{-- <td>
                                    <div class="hstack gap-2 flex-wrap">
                                        <a href="javascript:void(0);" class="text-info fs-14 lh-1 edit-btn"
                                           data-id="{{$item->id}}"
                                           data-name="{{$item->name}}"
                                           data-status="{{$item->status}}"
                                        >
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <a href="javascript:void(0);" onclick="deleteForm({{ $item->id }})" class="text-danger fs-14 lh-1"><i
                                                class="ri-delete-bin-5-line"></i></a>
                                    </div>
                                </td> --}}
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="4" class="text-danger text-center">No Data Available!</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
            {{$couriers->links('backEnd.includes.paginate')}}
        </div>
    </div>


    <!-- add Modal -->
    <div class="modal fade" id="add_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add Courier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="add_form">
                        @csrf
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" placeholder="name">
                            <label for="name">Name <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg name_error"></span>
                        </div>

                        {{--<div class="form-floating mb-3">
                            <input type="number" class="form-control" name="position" placeholder="Position">
                            <label for="name">Position <span class="text-danger">*</span></label>
                            <span class="text-danger error-msg name_error"></span>
                        </div>--}}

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
                    <h5 class="modal-title" id="staticBackdropLabel">Edit Courier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="edit-form">
                        @csrf
                        <input type="hidden" name="id" id="id_e">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" id="name_e" placeholder="name">
                            <label for="name_e">Name <span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg name_uerror"></span>
                        </div>

                        {{--<div class="form-floating mb-3">
                            <input type="text" class="form-control" name="position" id="position_e" placeholder="Position">
                            <label for="position_e">Position<span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg position_uerror"></span>
                        </div>--}}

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

    <script>
        $(document).ready(function () {
            $("#add_modal").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('courier.store') }}",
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
                                title: 'Courier added successfully',
                                showConfirmButton: false,
                                timer: 1000
                            });
                            window.location.reload();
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
                    url: "{{ route('courier.update') }}",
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
                                title: 'Courier update successfully',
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

            $(document).on('change', '.courier-status-toggle', function () {
                var courierId = $(this).data('id');
                var isChecked = $(this).is(':checked') ? 1 : 0;
                var checkbox = $(this);

                $.ajax({
                    url: "{{ route('courier.status.toggle') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        id: courierId,
                        status: isChecked
                    },
                    success: function (data) {
                        if (data.res_status == 1) {
                            if (isChecked == 1) {
                                $('#status_label_' + courierId).html('<span class="badge bg-success">Active</span>');
                            } else {
                                $('#status_label_' + courierId).html('<span class="badge bg-danger">Inactive</span>');
                            }
                            Swal.fire({
                                icon: 'success',
                                title: data.message,
                                showConfirmButton: false,
                                timer: 1000
                            });
                        } else {
                            checkbox.prop('checked', !isChecked);
                            Swal.fire({
                                icon: 'error',
                                title: 'Failed to update status',
                                showConfirmButton: true
                            });
                        }
                    },
                    error: function () {
                        checkbox.prop('checked', !isChecked);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error updating status',
                            showConfirmButton: true
                        });
                    }
                });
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
                        url: "{{ route('courier.delete') }}",
                        type: "GET",
                        data: {id: id},
                        success: function (data) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Courier Delete Successfully',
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


@extends('backEnd.layouts.master')
@section('title') Attribute @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Attribute List
            </div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add Attribute</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Name</th>
                        <th>Has Image</th>
                        <th>Item(s)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if (count($attributes)>0)
                        @foreach ($attributes as $key => $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>{{ $item->name }}</td>
                                <td>
                                    @if($item->has_image)
                                        <span class="badge bg-success">Yes</span>
                                    @else
                                        <span class="badge bg-secondary">No</span>
                                    @endif
                                </td>
                                <td>
                                    @foreach ($item->get_items as $attribute_item)
                                        <a onclick="return confirm('Are Your Sure?')" href="{{ route('attribute-item.delete',$attribute_item->id) }}"
                                           class="badge bg-danger-transparent">
                                            <i class="ri-delete-bin-5-line"></i>
                                        </a>
                                        <a href="javascript:void(0)" class="badge bg-info-transparent edit-item-btn" data-id="{{ $attribute_item->id }}"
                                           data-name="{{ $attribute_item->name }}">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <span class="badge bg-primary mb-1">{{ $attribute_item->name }}</span>
                                        <br>
                                    @endforeach
                                    <a href="javascript:void(0)" class="badge bg-success add-item-btn mt-1"
                                       data-attribute-id="{{$item->id}}"><i class="ti ti-plus"></i> Add Item
                                    </a>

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
                                        <a href="javascript:void(0);" class="text-info fs-14 lh-1 edit-btn" data-id="{{$item->id}}"
                                           data-name="{{$item->name}}" data-status="{{$item->status}}"
                                           data-has-image="{{$item->has_image ? 1 : 0}}">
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
                            <td colspan="6" class="text-danger text-center">No Data Available!</td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- add Modal -->
    <div class="modal fade" id="add_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add Attribute</h5>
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

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="has_image" id="add_has_image" value="1">
                                <label class="form-check-label" for="add_has_image">
                                    Has Variant Image <small class="text-muted">(Enable to upload image per variant)</small>
                                </label>
                            </div>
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


    <!-- add item Modal -->
    <div class="modal fade" id="add_attribute_item_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add Attribute Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="attribute_item_form">
                        @csrf
                        <input type="hidden" name="attribute_id" id="attribute_id">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" id="name_a" placeholder="name">
                            <label for="name_e">Name <span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg name_error"></span>
                        </div>

                        <button type="submit" class="btn btn-success m-1">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <!-- edit item Modal -->
    <div class="modal fade" id="edit_attribute_item_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Edit Attribute Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="attribute_item_update_form">
                        @csrf
                        <input type="hidden" name="attribute_id" id="attribute_id_ae">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" name="name" id="name_ae" placeholder="name">
                            <label for="name_e">Name<span class="text-danger">*</span></label>
                            <span class="text-danger uerror-msg name_error"></span>
                        </div>
                        <button type="submit" class="btn btn-success m-1">Update</button>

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
                    <h5 class="modal-title" id="staticBackdropLabel">Edit Attribute</h5>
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

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="has_image" id="edit_has_image" value="1">
                                <label class="form-check-label" for="edit_has_image">
                                    Has Variant Image <small class="text-muted">(Enable to upload image per variant)</small>
                                </label>
                            </div>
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

    <script>
        $(document).ready(function () {
            $("#add_form").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('attribute.store') }}",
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
                                title: 'Attribute added successfully',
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
                // Set has_image checkbox
                var hasImage = $(this).data('has-image');
                $('#edit_has_image').prop('checked', hasImage == 1);
                $('#edit_modal').modal('show');
            });


            $(document).on('click', '.add-item-btn', function () {
                $('#attribute_id').val($(this).data('attribute-id'));
                $('#add_attribute_item_modal').modal('show');

            });


            $("#attribute_item_form").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('attribute_item.store') }}",
                    type: "post",
                    data: $("#attribute_item_form").serialize(),
                    beforeSend: function () {
                        $(document).find('span.error-msg').text('');
                    },
                    success: function (data) {
                        if (data.res_status == 0) {
                            $.each(data.error, function (prefix, val) {
                                $('span.' + prefix + '_error').text(val[0]);
                            });
                        } else {
                            $('#add_attribute_item_modal').modal('hide');
                            $("#attribute_item_form")[0].reset();
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Attribute item added successfully',
                                showConfirmButton: false,
                                timer: 1000
                            })
                        }
                    },
                    error: function (data) {
                        var errors = data.responseJSON;
                        if ($.isEmptyObject(errors) == false) {
                            $.each(errors.errors, function (key, value) {
                                var ErrorId = '#' + key + 'Error';
                                $(ErrorId).removeClass("d-none");
                                $(ErrorId).text(value);
                            })
                        }
                    }
                })
            })


            $(document).on('click', '.edit-item-btn', function () {
                $('#attribute_id_ae').val($(this).data('id'));
                $('#name_ae').val($(this).data('name'));
                $('#edit_attribute_item_modal').modal('show');
            });


            // edit_attribute_item_modal
            $("#attribute_item_update_form").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('attribute_item.update') }}",
                    type: "post",
                    data: $("#attribute_item_update_form").serialize(),
                    beforeSend: function () {
                        $(document).find('span.uerror-msg').text('');
                    },
                    success: function (data) {
                        if (data.res_status == 0) {
                            $.each(data.error, function (prefix, val) {
                                $('span.' + prefix + '_error').text(val[0]);
                            });
                        } else {
                            $('#edit_attribute_item_modal').modal('hide');
                            $("#attribute_item_update_form")[0].reset();
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Attribute Item updated successfully',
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

            $("#edit-form").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('attribute.update') }}",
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
                                title: 'Attribute updated successfully',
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
                        url: "{{ route('attribute.delete') }}",
                        type: "GET",
                        data: {id: id},
                        success: function (data) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Attribute deleted successfully',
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

@extends('backEnd.layouts.master')
@section('title') Expense @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{ asset('backEnd/assets/libs/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
@endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Expense List
            </div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add Expense</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Expense Category</th>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php($i=1)
                    @if(count($expense)>0)
                        @foreach ($expense as $key => $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>{{ $item->get_expense_category->name }}</td>
                                <td>{{date('d-m-Y',strtotime($item->date))}}</td>
                                <td>{{ $item->name }}</td>
                                <td>TK {{ number_format($item->amount, 2) }}</td>
                                <td>{{ $item->get_payment_method->name }}</td>

                                <td>
                                    <div class="hstack gap-2 flex-wrap">
                                        <a href="javascript:void(0);" class="text-info fs-14 lh-1 edit-btn" data-id="{{$item->id}}" data-name="{{$item->name}}"
                                           data-expense_category_id="{{$item->expense_category_id}}" data-amount="{{ number_format($item->amount, 2,'.','') }}"
                                           data-note="{{$item->note}}"
                                           data-date="{{date('d-m-Y',strtotime($item->date))}}"
                                           data-payment_method_id="{{$item->payment_method_id}}">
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
            {{$expense->links('backEnd.includes.paginate')}}
        </div>
    </div>


    <!-- add Modal -->
    <div class="modal fade modal-md" id="add_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Add Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="store_form">
                        @csrf
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-floating mb-3">
                                    <input type="text" name="date" class="form-control" required id="date">
                                    <label for="name">Date <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg date_error"></span>
                                </div>

                                <div class="form-floating mb-4">
                                    <select class="form-select" required name="expense_category_id" id="expense_category_id">
                                        <option value="">--Select Expense Category--</option>
                                        @foreach ($expenseCategories as $expenseCategory)
                                            <option value="{{ $expenseCategory->id }}">{{ $expenseCategory->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="status">Expense Category <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg expense_category_id_error"></span>
                                </div>


                                <div class="form-floating mb-3">
                                    <input type="text" required class="form-control" name="name" placeholder="Expense Name">
                                    <label for="name">Expense Name <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg name_error"></span>
                                </div>

                                <div class="form-floating mb-3">
                                    <input type="number" required class="form-control" min="0" value="0" name="amount" placeholder="Expense Amount">
                                    <label for="name">Expense Amount <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg amount_error"></span>
                                </div>


                                <div class="form-floating mb-3">
                                    <textarea class="form-control" placeholder="Note" name="note" rows="6"></textarea>
                                    <label for="note">Note</label>
                                    <span class="text-danger error-msg note_error"></span>
                                </div>

                                <div class="form-floating mb-4">
                                    <select class="form-select" required name="payment_method_id" id="payment_method_id">
                                        <option value="">--Select Payment Method--</option>
                                        @foreach ($paymentMethods as $paymentMethod)
                                            <option value="{{ $paymentMethod->id }}">{{ $paymentMethod->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="status">Payment Method<span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg payment_method_id_error"></span>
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
    <div class="modal fade modal-md" id="edit_modal" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Edit Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="edit-form">
                        @csrf
                        <div class="row">
                            <input type="hidden" name="id" id="id_e">
                            <div class="col-md-12">
                                <div class="form-floating mb-3">
                                    <input type="text" name="date" class="form-control" required id="date_e">
                                    <label for="name">Date <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg date_uerror"></span>
                                </div>

                                <div class="form-floating mb-4">
                                    <select class="form-select" name="expense_category_id" id="expense_category_id_e">
                                        <option value="">--Select Expense Category--</option>
                                        @foreach ($expenseCategories as $expenseCategory)
                                            <option value="{{ $expenseCategory->id }}">{{ $expenseCategory->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="status">Expense Category <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg expense_category_id_uerror"></span>
                                </div>


                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="name" id="name_e" placeholder="Expense Name">
                                    <label for="name">Expense Name <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg name_uerror"></span>
                                </div>

                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="amount" id="amount_e" placeholder="Expense Amount">
                                    <label for="name">Expense Amount <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg amount_uerror"></span>
                                </div>


                                <div class="form-floating mb-3">
                                    <textarea class="form-control" placeholder="Note" name="note" id="note_e" rows="6"></textarea>
                                    <label for="note">Note</label>
                                    <span class="text-danger error-msg note_uerror"></span>
                                </div>

                                <div class="form-floating mb-4">
                                    <select class="form-select" name="payment_method_id" id="payment_method_id_e">
                                        <option value="">--Select Payment Method--</option>
                                        @foreach ($paymentMethods as $paymentMethod)
                                            <option value="{{ $paymentMethod->id }}">{{ $paymentMethod->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="status">Payment Method <span class="text-danger">*</span></label>
                                    <span class="text-danger error-msg payment_method_id_uerror"></span>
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
    <script src="{{ asset('backEnd/assets/libs/flatpickr/flatpickr.min.js') }}"></script>
    <!-- Sweetalerts JS -->
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>

    <script>
        $(document).ready(function () {
            flatpickr("#date", {
                dateFormat: "d-m-Y",
                defaultDate: new Date()
            });

            flatpickr("#date_e", {
                dateFormat: "d-m-Y",
                defaultDate: new Date()
            });

            $("#add_modal").on('submit', function (e) {
                e.preventDefault();
                $.ajax({
                    url: "{{ route('expense.store') }}",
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
                                title: 'Expense added successfully',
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
                $('#expense_category_id_e').val($(this).data('expense_category_id'));
                $('#amount_e').val($(this).data('amount'));
                $('#note_e').val($(this).data('note'));
                $('#payment_method_id_e').val($(this).data('payment_method_id'));
                $('#date_e').val($(this).data('date'));
                $('#edit_modal').modal('show');
            });

            $("#edit-form").on('submit', function (e) {
                e.preventDefault();
                var id = $('#id_e').val();
                $.ajax({
                    url: "{{ route('expense.update') }}",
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
                                title: 'Expense update successfully',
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
                        url: "{{ route('expense.delete') }}",
                        type: "GET",
                        data: {id: id},
                        success: function (data) {
                            $("#mytable").load(location.href + ' #mytable>*', "");
                            Swal.fire({
                                icon: 'success',
                                title: 'Expense Delete Successfully',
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


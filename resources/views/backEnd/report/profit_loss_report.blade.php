@extends('backEnd.layouts.master')
@section('title') Profit Loss Report @endsection

@section('css')
    <!-- Sweetalerts CSS -->
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.css')}}">
    <link rel="stylesheet" href="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.css')}}">
    <link href="{{asset('backEnd/assets/libs/select2/select2.min.css')}}" rel="stylesheet"/>
@endsection

{{-- @php
    $profitLoss = $data['profitLoss'] ?? [];
@endphp --}}

{{-- $profitLoss --}}

@section('body')
    {{-- @dd($profitLoss); --}}
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">
                Profit Loss Report
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-12">
                    <form action="" method="get">
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label" for="end_date">Start Date</label>
                                <input type="text" name="start_date" class="form-control" required id="start_date" value="{{request()->query('start_date')??""}}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="end_date">End Date</label>
                                <input type="text" name="end_date" class="form-control" required id="end_date" value="{{request()->query('end_date')??""}}">
                            </div>

                            <div class="col-md-4" style="margin-top: 28px">
                                <div class="btn-list mt-md-0">
                                    <button type="submit" class="btn btn-info btn-wave waves-effect waves-light">
                                        <i class="ti ti-search d-inline-block"></i> Search
                                    </button>

                                    <a href="{{route('report.profit_loss')}}" class="btn btn-dark btn-wave waves-effect waves-light">
                                        <i class="ti ti-refresh-dot d-inline-block"></i> Reset
                                    </a>
                                </div>
                            </div>

                            {{--<div class="col-md-4" style="margin-top: 28px">
                                <div class="btn-list mt-md-0">
                                    <button type="submit" class="btn btn-primary btn-wave waves-effect waves-light">
                                        <i class="ri-filter-3-fill me-2 align-middle d-inline-block"></i>Filters
                                    </button>

                                    <button type="submit" class="btn btn-outline-danger btn-wave waves-effect waves-light">
                                        <i class="ri-refresh-fill me-2 align-middle d-inline-block"></i>Reset
                                    </button>

                                    <button type="submit" class="btn btn-outline-secondary btn-wave waves-effect waves-light">
                                        <i class="ri-printer-line me-2 align-middle d-inline-block"></i>Print
                                    </button>
                                </div>
                            </div>--}}
                        </div>
                    </form>

                </div>
            </div>

            <div class="table-responsive">
                @if(count($profitLoss)>0)
                    <table id="mytable" class="table table-bordered text-nowrap" style="width:100%">
                        <thead>
                        <tr>
                            <th>Month</th>
                            <th>Sell Price</th>
                            <th>Purchase Cost</th>
                            <th>Expenses</th>
                            <th>Damage</th>
                            <th>Profit</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php($i=1)
                        @if(count($profitLoss)>0)
                            @foreach ($profitLoss as $key => $item)
                                <tr>
                                    <td>{{ $key }}</td>
                                    <td>{{ $subTotal = $item->sum('sub_total') }}</td>
                                    <td>{{ $purchaseCost = $item->sum('purchase_cost') }}</td>
                                    <td>{{ $item->expense }}</td>
                                    <td>{{ $item->damage }}</td>
                                    <td>{{ ($subTotal - ($purchaseCost + $item->expense + $item->damage)) }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="8" class="text-danger text-center">No Data Available</td>
                            </tr>
                        @endif
                        </tbody>
                    </table>
                @else
                    <div>
                        <div class="alert alert-danger" role="alert">
                            Please Select Start and End Month
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>



@endsection

@section('js')
    <!-- Sweetalerts JS -->

    <script src="{{asset('backEnd/assets/libs/flatpickr/flatpickr.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/sweetalert2/sweetalert2.min.js')}}"></script>
    <script src="{{asset('backEnd/assets/libs/select2/select2.min.js')}}"></script>

    <script type="text/javascript">

        flatpickr("#start_date", {
            dateFormat: "d-m-Y",
            //defaultDate: new Date()
        });

        flatpickr("#end_date", {
            dateFormat: "d-m-Y",
            //defaultDate: new Date()
        });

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
                $('#balance_e').val($(this).data('balance'));
                $('#old_avatar_e').val($(this).data('avatar'));
                $('#status_e').val($(this).data('status'));

                $('#store_e').select2().val($(this).data('stores')).trigger('change');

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


@extends('backEnd.layouts.master')
@section('title') Accounts @endsection

@section('body')
    <div class="card custom-card">
        <div class="card-header justify-content-between">
            <div class="card-title">Accounts List</div>
            <div class="prism-toggle">
                <button type="button" class="btn btn-sm btn-success-gradient" data-bs-toggle="modal" data-bs-target="#add_modal">Add Account</button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Balance</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($i=1)
                        @if(count($accounts)>0)
                            @foreach($accounts as $account)
                                <tr>
                                    <td>{{ $i++ }}</td>
                                    <td>{{ $account->name }}</td>
                                    <td>{{ ucfirst($account->type) }}</td>
                                    <td>{{ number_format($account->balance,2) }}</td>
                                    <td>
                                        <a href="javascript:void(0);" class="text-info edit-btn" data-id="{{ $account->id }}" data-name="{{ $account->name }}" data-type="{{ $account->type }}"><i class="ri-edit-line"></i></a>
                                        <a href="{{ route('account.delete', $account->id) }}" class="text-danger"><i class="ri-delete-bin-5-line"></i></a>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="text-center text-danger">No Data Available!</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            {{ $accounts->links() }}
        </div>
    </div>

    <!-- Add Account Modal -->
    <div class="modal fade" id="add_modal">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="store_form">
                    @csrf
                    <div class="modal-header"><h5>Add Account</h5></div>
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" name="name" class="form-control" placeholder="Account Name">
                            <label>Account Name</label>
                            <span class="text-danger error-msg name_error"></span>
                        </div>
                        <div class="form-floating mb-3">
                            <select name="type" class="form-select">
                                <option value="">Select Type</option>
                                <option value="asset">Asset</option>
                                <option value="liability">Liability</option>
                                <option value="equity">Equity</option>
                                <option value="revenue">Revenue</option>
                                <option value="expense">Expense</option>
                            </select>
                            <label>Account Type</label>
                            <span class="text-danger error-msg type_error"></span>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-success">Save</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Account Modal -->
    <div class="modal fade" id="edit_modal">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="edit_form">
                    @csrf
                    <input type="hidden" name="id" id="id_e">
                    <div class="modal-header"><h5>Edit Account</h5></div>
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" name="name" class="form-control" id="name_e">
                            <label>Account Name</label>
                            <span class="text-danger error-msg name_uerror"></span>
                        </div>
                        <div class="form-floating mb-3">
                            <select name="type" class="form-select" id="type_e">
                                <option value="">Select Type</option>
                                <option value="asset">Asset</option>
                                <option value="liability">Liability</option>
                                <option value="equity">Equity</option>
                                <option value="revenue">Revenue</option>
                                <option value="expense">Expense</option>
                            </select>
                            <label>Account Type</label>
                            <span class="text-danger error-msg type_uerror"></span>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-success">Update</button></div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('js')
<script>
    $(document).ready(function () {
        // Add account AJAX
        $("#store_form").submit(function(e){
            e.preventDefault();
            $.ajax({
                url: "{{ route('account.store') }}",
                type: "POST",
                data: $(this).serialize(),
                beforeSend: function(){ $(document).find('span.error-msg').text(''); },
                success: function(data){
                    if(data.res_status == 0){
                        $.each(data.error, function(prefix,val){
                            $('span.'+prefix+'_error').text(val[0]);
                        });
                    } else {
                        $('#add_modal').modal('hide');
                        $("#store_form")[0].reset();
                        location.reload();
                    }
                }
            });
        });

        // Edit button populate
        $(document).on('click','.edit-btn', function(){
            $('#id_e').val($(this).data('id'));
            $('#name_e').val($(this).data('name'));
            $('#type_e').val($(this).data('type'));
            $('#edit_modal').modal('show');
        });

        // Update account AJAX
        $("#edit_form").submit(function(e){
            e.preventDefault();
            $.ajax({
                url: "{{ route('account.update') }}",
                type: "POST",
                data: $(this).serialize(),
                beforeSend: function(){ $(document).find('span.error-msg').text(''); },
                success: function(data){
                    if(data.res_status == 0){
                        $.each(data.error, function(prefix,val){
                            $('span.'+prefix+'_uerror').text(val[0]);
                        });
                    } else {
                        $('#edit_modal').modal('hide');
                        location.reload();
                    }
                }
            });
        });
    });
</script>
@endsection

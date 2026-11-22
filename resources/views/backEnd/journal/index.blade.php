@extends('backEnd.layouts.master')
@section('title') Journal Entries @endsection
@section('css')
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--open {
            z-index: 100000 !important;
        }
    </style>
@endsection

@section('body')
<div class="card custom-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Journal Entries</h5>
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#add_modal">
            <i class="ri-add-line"></i> Add Journal Entry
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table text-nowrap table-hover border table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Details</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($journals as $index => $journal)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ date('d-m-Y', strtotime($journal->entry_date)) }}</td>
                            <td>{{ $journal->description ?? '-' }}</td>
                            <td>
                                <ul class="mb-0">
                                    @foreach($journal->items as $item)
                                        <li>{{ $item->account->name }} - <strong>{{ ucfirst($item->type) }}</strong>: {{ number_format($item->amount,2) }}</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <button class="btn btn-info btn-sm edit-btn"
                                        data-id="{{ $journal->id }}"
                                        data-date="{{ $journal->entry_date }}"
                                        data-description="{{ $journal->description }}"
                                        data-items='@json($journal->items)'>
                                    <i class="ri-edit-line"></i>
                                </button>
                                <a href="{{ route('journal.delete', $journal->id) }}" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">
                                    <i class="ri-delete-bin-5-line"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">No journal entries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $journals->links() }}
        </div>
    </div>
</div>

{{-- Add Modal --}}
<div class="modal fade" id="add_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="store_form">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Journal Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <input type="date" name="entry_date" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" name="description" class="form-control description-input d-none" placeholder="Type Description">
                                <div class="description-select w-100">
                                    <select name="description" class="form-select select2">
                                        <option value="">-- Select Journal --</option>
                                        @foreach($selectJournals as $desc)
                                            <option value="{{ $desc }}">{{ $desc }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-success btn-sm toggle-mode" title="Switch">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 3l4 4l-4 4"></path>
                                        <path d="M10 7h10"></path>
                                        <path d="M8 13l-4 4l4 4"></path>
                                        <path d="M4 17h9"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="journal_rows"></div>
                    <button type="button" id="add_row" class="btn btn-secondary btn-sm"><i class="ri-add-line"></i> Add Row</button>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div class="modal fade" id="edit_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="edit_form">
                @csrf
                <input type="hidden" name="id" id="id_e">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Journal Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <input type="date" name="entry_date" id="date_e" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <div class="d-flex align-items-center gap-2">
                                <input type="text" name="description" class="form-control description-input d-none" placeholder="Type Description">
                                <div class="description-select w-100" >
                                    <select name="description" class="form-select select2">
                                        <option value="">-- Select Journal --</option>
                                        @foreach($selectJournals as $desc)
                                            <option value="{{ $desc }}">{{ $desc }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-success btn-sm toggle-mode" title="Switch">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 3l4 4l-4 4"></path>
                                        <path d="M10 7h10"></path>
                                        <path d="M8 13l-4 4l4 4"></path>
                                        <path d="M4 17h9"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div id="journal_rows_edit"></div>
                    <button type="button" id="add_row_edit" class="btn btn-secondary btn-sm"><i class="ri-add-line"></i> Add Row</button>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Update Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function(){

    // Initialize Select2
    function initSelect2() {
        $('select.select2').select2({
            placeholder: "Select an option",
            allowClear: true,
            width: '100%'
        });
    }
    initSelect2();

    // Function to create a journal row
    function createJournalRow(accounts, selectedAccount = '', type = '', amount = '') {
        let accountOptions = '<option value="">Select Account</option>';
        accounts.forEach(acc => {
            accountOptions += `<option value="${acc.id}" ${acc.id == selectedAccount ? 'selected' : ''}>${acc.name}</option>`;
        });
        let typeOptions = `<option value="debit" ${type=='debit'?'selected':''}>Debit</option>
                           <option value="credit" ${type=='credit'?'selected':''}>Credit</option>`;
        return `<div class="row g-2 mb-2 journal-row">
            <div class="col-md-4">
                <select name="accounts[]" class="form-select select2" required>${accountOptions}</select>
            </div>
            <div class="col-md-3">
                <select name="types[]" class="form-select" required>${typeOptions}</select>
            </div>
            <div class="col-md-3">
                <input type="number" name="amounts[]" class="form-control form-control-sm" step="0.01" min="0.01" value="${amount}" placeholder="Amount" required>
            </div>
            <div class="col-md-2 d-grid">
                <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
            </div>
        </div>`;
    }

    let accounts = @json($accounts); // Accounts from Laravel

    // Initial row in Add modal
    $("#journal_rows").append(createJournalRow(accounts));
    initSelect2();

    // Add row button
    $("#add_row").click(function(){
        $("#journal_rows").append(createJournalRow(accounts));
        initSelect2();
    });

    $("#add_row_edit").click(function(){
        $("#journal_rows_edit").append(createJournalRow(accounts));
        initSelect2();
    });

    // Remove row
    $(document).on('click','.remove-row',function(){
        let parentModal = $(this).closest(".modal-body");
        if(parentModal.find(".journal-row").length > 1){
            $(this).closest(".journal-row").remove();
        }
    });

    // AJAX store
    $("#store_form").submit(function(e){
        e.preventDefault();
        $.post("{{ route('journal.store') }}", $(this).serialize(), function(data){
            if(data.res_status == 1){
                $('#add_modal').modal('hide');
                location.reload();
            } else {
                alert('Something went wrong!');
            }
        });
    });

    // Edit button populate
    $(document).on('click','.edit-btn',function(){
        let items = $(this).data('items');
        let description = $(this).data('description') || '';

        $('#id_e').val($(this).data('id'));
        $('#date_e').val($(this).data('date'));

        let $select = $('#edit_modal .description-select select');
        let $input = $('#edit_modal .description-input');

        if(description && $select.find(`option[value='${description}']`).length > 0){
            // Description exists in dropdown
            $select.val(description).trigger('change');
            $select.removeClass('d-none');
            $input.addClass('d-none').val('');
        } else if(description) {
            // Description not in dropdown, use input
            $input.val(description).removeClass('d-none');
            $select.addClass('d-none').val('');
        } else {
            // Empty description
            $select.val('').trigger('change').removeClass('d-none');
            $input.addClass('d-none').val('');
        }

        // Populate journal rows
        $("#journal_rows_edit").empty();
        items.forEach(function(item){
            $("#journal_rows_edit").append(createJournalRow(accounts, item.account_id, item.type, item.amount));
        });
        initSelect2();
        $('#edit_modal').modal('show');
    });


    // AJAX update
    $("#edit_form").submit(function(e){
        e.preventDefault();
        $.post("{{ route('journal.update') }}", $(this).serialize(), function(data){
            if(data.res_status == 1){
                $('#edit_modal').modal('hide');
                location.reload();
            } else {
                alert('Something went wrong!');
            }
        });
    });

    // Toggle Input / Select
    $(document).on("click",".toggle-mode", function () {
        let parent = $(this).closest('.d-flex');
        parent.find(".description-input").toggleClass("d-none");
        parent.find(".description-select").toggleClass("d-none");
    });

});
</script>
@endsection

<div class="table-responsive">
    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <h6 class="mb-0 fw-bold"><i class="ti ti-history me-1 text-warning"></i> Activity History for Invoice #<span class="text-primary">{{ $invoiceId }}</span></h6>
        <span class="badge bg-light text-dark border">{{ count($transactions) }} Log(s)</span>
    </div>
    <table class="table table-bordered table-hover text-nowrap align-middle">
        <thead class="table-light">
            <tr>
                <th style="width: 50px;" class="text-center">#</th>
                <th style="width: 140px;">User</th>
                <th style="width: 120px;">Action</th>
                <th>Message / Changes</th>
                <th style="width: 180px;">Date & Time</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $i => $txn)
                @php
                    $data = $txn->data ?? [];
                    $hasDiff = isset($data['changes']) || isset($data['before']);
                    $actionLower = strtolower($txn->action ?? '');
                    
                    $userModel = $txn->user_type;
                    $user = $txn->user;
                    $userName = $user ? $user->name : ($userModel && class_exists($userModel) ? ($userModel::find($txn->user_id)->name ?? 'User #' . $txn->user_id) : 'System');
                @endphp
                <tr>
                    <td class="text-center fw-semibold text-muted">{{ $i + 1 }}</td>
                    <td>
                        <span class="badge bg-outline-secondary"><i class="ti ti-user me-1"></i>{{ $userName }}</span>
                    </td>
                    <td>
                        @if(str_contains($actionLower, 'create'))
                            <span class="badge bg-success-transparent text-success border border-success"><i class="ti ti-plus me-1"></i>{{ ucfirst($txn->action) }}</span>
                        @elseif(str_contains($actionLower, 'status'))
                            <span class="badge bg-info-transparent text-info border border-info"><i class="ti ti-refresh me-1"></i>{{ ucfirst($txn->action) }}</span>
                        @elseif(str_contains($actionLower, 'update'))
                            <span class="badge bg-warning-transparent text-warning border border-warning"><i class="ti ti-edit me-1"></i>{{ ucfirst($txn->action) }}</span>
                        @else
                            <span class="badge bg-primary-transparent text-primary border border-primary">{{ ucfirst($txn->action) }}</span>
                        @endif
                    </td>
                    <td class="text-wrap">
                        <span class="text-dark">{{ $data['message'] ?? 'No description' }}</span>
                        @if($hasDiff)
                            <a href="{{ route('sale.transaction.details', $txn->id) }}" class="badge bg-primary ms-2" target="_blank" title="View Full Details">
                                <i class="ti ti-eye"></i> View Details
                            </a>
                        @endif
                    </td>
                    <td>
                        <span class="text-muted"><i class="ti ti-calendar-time me-1"></i>{{ $txn->created_at ? $txn->created_at->format('d M, Y h:i A') : '---' }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-danger fw-bold text-center py-4">
                        <i class="ti ti-info-circle fs-4 d-block mb-1"></i>
                        No transaction history found for this sale.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

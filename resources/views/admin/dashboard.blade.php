@extends('admin.layouts.app')
@section('heading', 'Dashboard')
@section('subheading', 'Overview of your group savings')

@section('content')
<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Total Savings</div>
                    <div class="stat-value">৳{{ number_format($totalSavings, 0) }}</div>
                </div>
                <div class="stat-icon" style="background: #dcfce7; color: #16a34a;">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Total Investment</div>
                    <div class="stat-value">৳{{ number_format($totalInvestment, 0) }}</div>
                </div>
                <div class="stat-icon" style="background: #dbeafe; color: #2563eb;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Total Profit</div>
                    <div class="stat-value">৳{{ number_format($totalProfit, 0) }}</div>
                </div>
                <div class="stat-icon" style="background: #fef3c7; color: #d97706;">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Active Members</div>
                    <div class="stat-value">{{ $totalMembers }}</div>
                </div>
                <div class="stat-icon" style="background: #ede9fe; color: #7c3aed;">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Info Row -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body text-center p-4">
                <div class="stat-icon mx-auto mb-3" style="background: #ede9fe; color: #7c3aed;">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
                <h6 class="text-muted">Current Manager</h6>
                <h5 class="fw-bold">{{ $currentManager?->name ?? 'Not Assigned' }}</h5>
                @if($currentManager)
                    <small class="text-muted">{{ $currentManager->phone }}</small>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body text-center p-4">
                <div class="stat-icon mx-auto mb-3" style="background: #dcfce7; color: #16a34a;">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <h6 class="text-muted">Paid This Month</h6>
                <h5 class="fw-bold">{{ $paidThisMonth }} / {{ $totalMembers }}</h5>
                <small class="text-muted">{{ $totalMembers - $paidThisMonth }} pending</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body text-center p-4">
                <div class="stat-icon mx-auto mb-3" style="background: #dbeafe; color: #2563eb;">
                    <i class="bi bi-folder-fill"></i>
                </div>
                <h6 class="text-muted">Active Projects</h6>
                <h5 class="fw-bold">{{ $activeProjects }}</h5>
                <small class="text-muted">ongoing investments</small>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header p-3">
                <i class="bi bi-clock-history"></i> Recent Payments
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Member</th><th>Amount</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($recentPayments as $payment)
                        <tr>
                            <td>{{ $payment->user->name }}</td>
                            <td>৳{{ number_format($payment->amount, 0) }}</td>
                            <td>{{ $payment->paid_at?->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No payments yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header p-3">
                <i class="bi bi-receipt"></i> Recent Transactions
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Type</th><th>Amount</th><th>Description</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $txn)
                        <tr>
                            <td>
                                <span class="badge {{ $txn->type == 'income' ? 'badge-paid' : 'badge-pending' }}">
                                    {{ ucfirst($txn->type) }}
                                </span>
                            </td>
                            <td>৳{{ number_format($txn->amount, 0) }}</td>
                            <td>{{ Str::limit($txn->description, 30) }}</td>
                            <td>{{ $txn->date->format('d M') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No transactions yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

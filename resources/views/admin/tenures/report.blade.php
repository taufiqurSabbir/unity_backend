@extends('admin.layouts.app')
@section('heading', 'Manager Report: ' . $tenure->user->name)
@section('subheading', $tenure->start_date->format('d M Y') . ' — ' . ($tenure->end_date?->format('d M Y') ?: 'Present'))

@section('content')
<!-- Financial Summary -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Total Collected</div>
            <div class="stat-value text-success">৳{{ number_format($tenure->totalCollected(), 0) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Total Invested</div>
            <div class="stat-value text-primary">৳{{ number_format($tenure->totalInvested(), 0) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Total Profit</div>
            <div class="stat-value text-warning">৳{{ number_format($tenure->totalProfit(), 0) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-label">Net Balance</div>
            <div class="stat-value">৳{{ number_format($tenure->totalCollected() + $tenure->totalIncome() - $tenure->totalExpenses(), 0) }}</div>
        </div>
    </div>
</div>

<!-- Payments by Month -->
<div class="card mb-4">
    <div class="card-header p-3">
        <i class="bi bi-calendar-check"></i> Monthly Payment Breakdown
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Month</th><th>Member</th><th>Amount</th><th>Status</th><th>Paid At</th></tr>
            </thead>
            <tbody>
                @foreach($paymentsByMonth as $monthKey => $monthPayments)
                    <tr class="table-light">
                        <td colspan="5" class="fw-bold">{{ \Carbon\Carbon::parse($monthKey . '-01')->format('F Y') }}</td>
                    </tr>
                    @foreach($monthPayments as $payment)
                    <tr>
                        <td></td>
                        <td>{{ $payment->user->name }}</td>
                        <td>৳{{ number_format($payment->amount, 0) }}</td>
                        <td>
                            <span class="badge {{ $payment->status == 'paid' ? 'badge-paid' : 'badge-pending' }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </td>
                        <td>{{ $payment->paid_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Projects -->
@if($tenure->projects->count() > 0)
<div class="card mb-4">
    <div class="card-header p-3">
        <i class="bi bi-folder-fill"></i> Projects During Tenure
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Title</th><th>Type</th><th>Investment</th><th>Profit</th><th>Expenses</th><th>Net</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach($tenure->projects as $project)
                <tr>
                    <td class="fw-semibold">{{ $project->title }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($project->type)) }}</td>
                    <td>৳{{ number_format($project->investment_amount, 0) }}</td>
                    <td>৳{{ number_format($project->profit_amount, 0) }}</td>
                    <td>৳{{ number_format($project->totalExpenses(), 0) }}</td>
                    <td class="{{ $project->netProfit() >= 0 ? 'text-success' : 'text-danger' }} fw-bold">
                        ৳{{ number_format($project->netProfit(), 0) }}
                    </td>
                    <td><span class="badge badge-active">{{ ucfirst($project->status) }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Transactions -->
@if($tenure->transactions->count() > 0)
<div class="card">
    <div class="card-header p-3">
        <i class="bi bi-receipt"></i> Transactions During Tenure
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Type</th><th>Category</th><th>Amount</th><th>Description</th><th>Date</th></tr>
            </thead>
            <tbody>
                @foreach($tenure->transactions as $txn)
                <tr>
                    <td>
                        <span class="badge {{ $txn->type == 'income' ? 'badge-paid' : 'badge-pending' }}">
                            {{ ucfirst($txn->type) }}
                        </span>
                    </td>
                    <td>{{ $txn->category }}</td>
                    <td>৳{{ number_format($txn->amount, 0) }}</td>
                    <td>{{ $txn->description }}</td>
                    <td>{{ $txn->date->format('d M Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="mt-4">
    <a href="{{ route('admin.tenures.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Tenures
    </a>
</div>
@endsection

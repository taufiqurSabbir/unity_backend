@extends('admin.layouts.app')

@section('title', 'Remove Member')
@section('heading', 'Remove Member')
@section('subheading', 'Review financial details before removing')

@section('content')
<div class="row g-4">
    {{-- Member Info --}}
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="rounded-circle bg-danger bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;">
                    <i class="bi bi-person-fill text-danger" style="font-size:2rem;"></i>
                </div>
                <h5 class="mb-1">{{ $member->name }}</h5>
                <p class="text-muted mb-0"><i class="bi bi-phone"></i> {{ $member->phone }}</p>
                @if($member->joined_at)
                <small class="text-muted">Joined: {{ \Carbon\Carbon::parse($member->joined_at)->format('d M Y') }}</small>
                @endif
            </div>
        </div>
    </div>

    {{-- Financial Summary --}}
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-wallet2"></i> Financial Summary</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-primary fw-bold fs-4">৳{{ number_format($summary['total_paid']) }}</div>
                            <small class="text-muted">Regular Payments ({{ $summary['paid_months'] }} months)</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-info fw-bold fs-4">৳{{ number_format($summary['total_boost']) }}</div>
                            <small class="text-muted">Boost Payments</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center bg-primary bg-opacity-10">
                            <div class="text-primary fw-bold fs-4">৳{{ number_format($summary['total_contribution']) }}</div>
                            <small class="text-muted">Total Contribution</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-success fw-bold fs-5">৳{{ number_format($summary['fines_paid']) }}</div>
                            <small class="text-muted">Fines Paid</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-danger fw-bold fs-5">৳{{ number_format($summary['fines_pending']) }}</div>
                            <small class="text-muted">Fines Pending</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center">
                            <div class="text-warning fw-bold fs-5">{{ $summary['pending_months'] }}</div>
                            <small class="text-muted">Unpaid Months</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Penalty & Refund Calculator --}}
        <div class="card border-danger">
            <div class="card-header bg-danger text-white"><i class="bi bi-calculator"></i> Penalty & Refund Calculator</div>
            <div class="card-body">
                <form action="{{ route('admin.members.process-remove', $member) }}" method="POST" id="removeForm">
                    @csrf

                    <div class="row align-items-end mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Penalty Percentage</label>
                            <div class="input-group">
                                <input type="number" name="penalty_percent" id="penaltyPercent" class="form-control form-control-lg"
                                       value="10" min="0" max="100" step="1" required>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-danger">Penalty Amount (Kept)</label>
                            <div class="form-control form-control-lg bg-danger bg-opacity-10 text-danger fw-bold" id="penaltyAmount">
                                ৳{{ number_format($summary['total_contribution'] * 0.10) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-success">Refund Amount (Returned)</label>
                            <div class="form-control form-control-lg bg-success bg-opacity-10 text-success fw-bold" id="refundAmount">
                                ৳{{ number_format($summary['total_contribution'] * 0.90) }}
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-warning mb-3">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>This action cannot be undone.</strong> The member will be deactivated, penalty recorded as group income, and refund recorded as expense.
                    </div>

                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-danger"
                                onclick="return confirm('Are you sure you want to remove {{ $member->name }}?')">
                            <i class="bi bi-person-x-fill"></i> Remove Member & Process Refund
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const totalContribution = {{ $summary['total_contribution'] }};
    const penaltyInput = document.getElementById('penaltyPercent');
    const penaltyDisplay = document.getElementById('penaltyAmount');
    const refundDisplay = document.getElementById('refundAmount');

    function formatNum(n) {
        return '৳' + Math.round(n).toLocaleString('en-IN');
    }

    penaltyInput.addEventListener('input', function() {
        const pct = parseFloat(this.value) || 0;
        const penalty = totalContribution * (pct / 100);
        const refund = totalContribution - penalty;
        penaltyDisplay.textContent = formatNum(penalty);
        refundDisplay.textContent = formatNum(refund);
    });
</script>
@endpush

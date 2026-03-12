@extends('admin.layouts.app')
@section('heading', 'Manager Tenures')
@section('subheading', 'Assign and manage rotating managers')

@section('content')
<!-- Assign New Manager -->
<div class="card mb-4">
    <div class="card-header p-3">
        <i class="bi bi-person-plus-fill"></i> Assign New Manager
    </div>
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.tenures.assign') }}" class="row g-3 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label fw-semibold">Select Member</label>
                <select name="user_id" class="form-select" required>
                    <option value="">— Choose Member —</option>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->phone }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="{{ now()->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">End Date (optional)</label>
                <input type="date" class="form-control" name="end_date">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-check-circle"></i> Assign
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tenure History -->
<div class="card">
    <div class="card-header p-3">
        <i class="bi bi-clock-history"></i> Tenure History
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Manager</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Payments</th>
                    <th>Collected</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tenures as $tenure)
                <tr>
                    <td class="fw-semibold">{{ $tenure->user->name }}</td>
                    <td>{{ $tenure->start_date->format('d M Y') }}</td>
                    <td>{{ $tenure->end_date?->format('d M Y') ?? '—' }}</td>
                    <td>
                        <span class="badge {{ $tenure->is_active ? 'badge-active' : 'bg-secondary' }}">
                            {{ $tenure->is_active ? 'Active' : 'Ended' }}
                        </span>
                    </td>
                    <td>{{ $tenure->payments_count }}</td>
                    <td>৳{{ number_format($tenure->totalCollected(), 0) }}</td>
                    <td>
                        <a href="{{ route('admin.tenures.report', $tenure) }}" class="btn btn-sm btn-outline-primary" title="View Report">
                            <i class="bi bi-file-earmark-bar-graph"></i>
                        </a>
                        @if($tenure->is_active)
                        <form action="{{ route('admin.tenures.end', $tenure) }}" method="POST" class="d-inline" onsubmit="return confirm('End this tenure?')">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger" title="End Tenure">
                                <i class="bi bi-stop-circle"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-3">No tenures yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

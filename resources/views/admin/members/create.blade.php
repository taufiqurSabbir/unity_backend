@extends('admin.layouts.app')
@section('heading', 'Add New Member')

@section('content')
<div class="row g-4">
    {{-- Due Info Alert --}}
    @if(isset($dueInfo) && $dueInfo['total_months'] > 0)
    <div class="col-12">
        <div class="alert alert-info border-0 shadow-sm">
            <div class="d-flex align-items-center mb-2">
                <i class="bi bi-info-circle-fill fs-4 me-2"></i>
                <h6 class="mb-0">New Member Dues Information</h6>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-3">
                    <div class="bg-white rounded p-3 text-center">
                        <div class="fw-bold fs-5 text-primary">{{ $dueInfo['total_months'] }}</div>
                        <small class="text-muted">Total Months</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="bg-white rounded p-3 text-center">
                        <div class="fw-bold fs-5 text-primary">৳{{ number_format($dueInfo['monthly_amount']) }}</div>
                        <small class="text-muted">Monthly Amount</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="bg-white rounded p-3 text-center">
                        <div class="fw-bold fs-3 text-danger">৳{{ number_format($dueInfo['total_due']) }}</div>
                        <small class="text-muted">Total Due for New Member</small>
                    </div>
                </div>
                <div class="col-md-3 d-flex align-items-center">
                    <small class="text-muted">
                        <i class="bi bi-exclamation-triangle"></i>
                        A new member must pay all previous months to catch up with existing members.
                    </small>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="col-md-8">
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.members.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email (optional)</label>
                        <input type="email" class="form-control" name="email" value="{{ old('email') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" class="form-control" name="password" required>
                        <small class="text-muted">Members will use this password to log in to the mobile app.</small>
                    </div>

                    @if(isset($dueInfo) && $dueInfo['total_months'] > 0)
                    <div class="mb-4 p-3 bg-warning bg-opacity-10 rounded border border-warning">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="create_dues" id="createDues" value="1" checked>
                            <label class="form-check-label fw-semibold" for="createDues">
                                Create pending dues for all {{ $dueInfo['total_months'] }} previous months
                                <span class="text-danger">(৳{{ number_format($dueInfo['total_due']) }} total)</span>
                            </label>
                        </div>
                        <small class="text-muted ms-4">Pending payments will be created so the new member can pay them.</small>
                    </div>
                    @endif

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> Add Member</button>
                        <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

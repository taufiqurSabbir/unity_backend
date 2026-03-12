@extends('admin.layouts.app')
@section('heading', 'Edit Member')

@section('content')
<div class="card" style="max-width: 600px;">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.members.update', $member) }}">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label fw-semibold">Full Name</label>
                <input type="text" class="form-control" name="name" value="{{ old('name', $member->name) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Phone Number</label>
                <input type="text" class="form-control" name="phone" value="{{ old('phone', $member->phone) }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Email (optional)</label>
                <input type="email" class="form-control" name="email" value="{{ old('email', $member->email) }}">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">New Password (leave blank to keep current)</label>
                <input type="password" class="form-control" name="password">
            </div>
            <div class="mb-4 form-check form-switch">
                <input type="checkbox" class="form-check-input" id="isActive" name="is_active" value="1" {{ $member->is_active ? 'checked' : '' }}>
                <label class="form-check-label" for="isActive">Active</label>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> Update</button>
                <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

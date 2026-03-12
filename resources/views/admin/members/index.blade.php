@extends('admin.layouts.app')
@section('heading', 'Members')
@section('subheading', 'Manage group members')

@section('content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.members.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Member
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($members as $i => $member)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="fw-semibold">{{ $member->name }}</td>
                    <td>{{ $member->phone }}</td>
                    <td>{{ $member->email ?? '—' }}</td>
                    <td>
                        @foreach($member->roles as $role)
                            <span class="badge {{ $role->name == 'admin' ? 'bg-danger' : ($role->name == 'manager' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                {{ ucfirst($role->name) }}
                            </span>
                        @endforeach
                    </td>
                    <td>
                        <span class="badge {{ $member->is_active ? 'badge-paid' : 'badge-pending' }}">
                            {{ $member->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>{{ $member->joined_at?->format('d M Y') ?? '—' }}</td>
                    <td>
                        <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('admin.members.toggle-status', $member) }}" method="POST" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ $member->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" title="{{ $member->is_active ? 'Deactivate' : 'Activate' }}">
                                <i class="bi {{ $member->is_active ? 'bi-x-circle' : 'bi-check-circle' }}"></i>
                            </button>
                        </form>
                        @if($member->is_active && !$member->hasRole('admin'))
                        <a href="{{ route('admin.members.remove', $member) }}" class="btn btn-sm btn-outline-danger" title="Remove & Refund">
                            <i class="bi bi-person-x"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

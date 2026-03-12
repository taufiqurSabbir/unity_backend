@extends('admin.layouts.app')

@section('title', 'Import Data')
@section('heading', 'Import Data')
@section('subheading', 'Upload CSV files to import existing data')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="stat-value">{{ $stats['members'] }}</div>
            <div class="stat-label">Members</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="stat-value">{{ $stats['payments'] }}</div>
            <div class="stat-label">Payments</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="stat-value">{{ $stats['boosts'] }}</div>
            <div class="stat-label">Boosts</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="stat-value">{{ $stats['transactions'] }}</div>
            <div class="stat-label">Transactions</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="stat-value">{{ $stats['projects'] }}</div>
            <div class="stat-label">Projects</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="stat-value">{{ $stats['fines'] }}</div>
            <div class="stat-label">Fines</div>
        </div>
    </div>
</div>

@if($tenures->count() > 0)
<div class="alert alert-info mb-4">
    <i class="bi bi-info-circle"></i> <strong>Manager Periods Loaded:</strong>
    @foreach($tenures as $t)
        <span class="badge bg-primary me-1">{{ $t['label'] }}</span>
    @endforeach
    <br><small class="text-muted">Data will be auto-assigned to the correct manager period based on dates.</small>
</div>
@else
<div class="alert alert-warning mb-4">
    <i class="bi bi-exclamation-triangle"></i> <strong>No Manager Periods Found!</strong> Import managers first so that payments, expenses, etc. can be auto-assigned to the correct manager period.
</div>
@endif

<div class="card">
    <div class="card-header p-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-managers"><i class="bi bi-person-badge"></i> Managers</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-members"><i class="bi bi-people"></i> Members</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-payments"><i class="bi bi-cash-stack"></i> Monthly Payments</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-boosts"><i class="bi bi-rocket-takeoff"></i> Boosts</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-expenses"><i class="bi bi-receipt"></i> Expenses</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-income"><i class="bi bi-graph-up-arrow"></i> Income/Profit</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-projects"><i class="bi bi-folder"></i> Projects</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-fines"><i class="bi bi-exclamation-triangle"></i> Fines</a></li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content">

            {{-- Managers --}}
            <div class="tab-pane fade show active" id="tab-managers">
                @include('admin.import._import_form', [
                    'type' => 'managers',
                    'title' => 'Import Manager Tenures',
                    'description' => 'Import manager periods first! The system will auto-assign all other data to the correct manager based on dates.',
                    'columns' => [
                        ['name' => 'phone', 'desc' => 'Manager phone number (must be existing member)', 'required' => true],
                        ['name' => 'start_date', 'desc' => 'Start date (YYYY-MM-DD)', 'required' => true],
                        ['name' => 'end_date', 'desc' => 'End date (YYYY-MM-DD). Leave empty for current manager.', 'required' => false],
                    ]
                ])
            </div>

            {{-- Members --}}
            <div class="tab-pane fade" id="tab-members">
                @include('admin.import._import_form', [
                    'type' => 'members',
                    'title' => 'Import Members',
                    'description' => 'Import new members into the group. Existing phone numbers will be skipped (user linked to group instead).',
                    'columns' => [
                        ['name' => 'name', 'desc' => 'Full name', 'required' => true],
                        ['name' => 'phone', 'desc' => 'Phone number (unique)', 'required' => true],
                        ['name' => 'password', 'desc' => 'Login password (default: password)', 'required' => false],
                        ['name' => 'joined_at', 'desc' => 'Date joined (YYYY-MM-DD)', 'required' => false],
                    ]
                ])
            </div>

            {{-- Monthly Payments --}}
            <div class="tab-pane fade" id="tab-payments">
                @include('admin.import._import_form', [
                    'type' => 'payments',
                    'title' => 'Import Monthly Payments',
                    'description' => 'Import regular monthly payment records. Manager period is auto-detected from month/year.',
                    'columns' => [
                        ['name' => 'phone', 'desc' => 'Member phone number', 'required' => true],
                        ['name' => 'amount', 'desc' => 'Payment amount', 'required' => true],
                        ['name' => 'month', 'desc' => 'Month number (1-12)', 'required' => true],
                        ['name' => 'year', 'desc' => 'Year (e.g. 2026)', 'required' => true],
                        ['name' => 'status', 'desc' => 'paid / pending / sent', 'required' => false],
                        ['name' => 'paid_at', 'desc' => 'Payment date (YYYY-MM-DD)', 'required' => false],
                    ]
                ])
            </div>

            {{-- Boosts --}}
            <div class="tab-pane fade" id="tab-boosts">
                @include('admin.import._import_form', [
                    'type' => 'boosts',
                    'title' => 'Import Boost Payments',
                    'description' => 'Import boost/extra payment records. Manager period auto-detected from month/year.',
                    'columns' => [
                        ['name' => 'phone', 'desc' => 'Member phone number', 'required' => true],
                        ['name' => 'amount', 'desc' => 'Boost amount', 'required' => true],
                        ['name' => 'month', 'desc' => 'Month number (1-12)', 'required' => true],
                        ['name' => 'year', 'desc' => 'Year', 'required' => true],
                        ['name' => 'status', 'desc' => 'paid / pending / sent', 'required' => false],
                        ['name' => 'paid_at', 'desc' => 'Payment date', 'required' => false],
                        ['name' => 'description', 'desc' => 'Boost description', 'required' => false],
                    ]
                ])
            </div>

            {{-- Expenses --}}
            <div class="tab-pane fade" id="tab-expenses">
                @include('admin.import._import_form', [
                    'type' => 'expenses',
                    'title' => 'Import Expenses',
                    'description' => 'Import expense transactions. Manager period auto-detected from date.',
                    'columns' => [
                        ['name' => 'category', 'desc' => 'Category (e.g. Seed Purchase)', 'required' => false],
                        ['name' => 'amount', 'desc' => 'Expense amount', 'required' => true],
                        ['name' => 'description', 'desc' => 'Description', 'required' => false],
                        ['name' => 'date', 'desc' => 'Date (YYYY-MM-DD)', 'required' => false],
                    ]
                ])
            </div>

            {{-- Income --}}
            <div class="tab-pane fade" id="tab-income">
                @include('admin.import._import_form', [
                    'type' => 'income',
                    'title' => 'Import Income / Profit',
                    'description' => 'Import income transactions. Manager period auto-detected from date.',
                    'columns' => [
                        ['name' => 'category', 'desc' => 'Category (e.g. Crop Sale)', 'required' => false],
                        ['name' => 'amount', 'desc' => 'Income amount', 'required' => true],
                        ['name' => 'description', 'desc' => 'Description', 'required' => false],
                        ['name' => 'date', 'desc' => 'Date (YYYY-MM-DD)', 'required' => false],
                    ]
                ])
            </div>

            {{-- Projects --}}
            <div class="tab-pane fade" id="tab-projects">
                @include('admin.import._import_form', [
                    'type' => 'projects',
                    'title' => 'Import Projects',
                    'description' => 'Import projects. Manager period auto-detected from start_date.',
                    'columns' => [
                        ['name' => 'title', 'desc' => 'Project title', 'required' => true],
                        ['name' => 'type', 'desc' => 'crop / land_purchase / land_rent / other', 'required' => true],
                        ['name' => 'investment_amount', 'desc' => 'Investment ৳', 'required' => false],
                        ['name' => 'profit_amount', 'desc' => 'Profit/Earning ৳', 'required' => false],
                        ['name' => 'status', 'desc' => 'planned / active / completed / cancelled', 'required' => false],
                        ['name' => 'description', 'desc' => 'Description', 'required' => false],
                        ['name' => 'start_date', 'desc' => 'Start date (YYYY-MM-DD)', 'required' => false],
                    ]
                ])
            </div>

            {{-- Fines --}}
            <div class="tab-pane fade" id="tab-fines">
                @include('admin.import._import_form', [
                    'type' => 'fines',
                    'title' => 'Import Fines',
                    'description' => 'Import fine records for members. Users must exist.',
                    'columns' => [
                        ['name' => 'phone', 'desc' => 'Member phone number', 'required' => true],
                        ['name' => 'amount', 'desc' => 'Fine amount', 'required' => true],
                        ['name' => 'reason', 'desc' => 'Fine reason', 'required' => false],
                        ['name' => 'status', 'desc' => 'pending / paid', 'required' => false],
                        ['name' => 'paid_at', 'desc' => 'Date paid (YYYY-MM-DD)', 'required' => false],
                    ]
                ])
            </div>

        </div>
    </div>
</div>
@endsection

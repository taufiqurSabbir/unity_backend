<div class="py-3">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="mb-1"><i class="bi bi-upload text-primary"></i> {{ $title }}</h5>
            <p class="text-muted mb-0" style="font-size: 0.9rem;">{{ $description }}</p>
        </div>
        <a href="{{ route('admin.import.template', $type) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-download"></i> Download Template
        </a>
    </div>

    {{-- Column Reference --}}
    <div class="table-responsive mb-3">
        <table class="table table-sm table-bordered mb-0" style="font-size: 0.85rem;">
            <thead class="table-light">
                <tr>
                    <th>Column</th>
                    <th>Description</th>
                    <th>Required</th>
                </tr>
            </thead>
            <tbody>
                @foreach($columns as $col)
                <tr>
                    <td><code>{{ $col['name'] }}</code></td>
                    <td>{{ $col['desc'] }}</td>
                    <td>
                        @if($col['required'])
                            <span class="badge bg-danger">Required</span>
                        @else
                            <span class="badge bg-secondary">Optional</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Upload Form --}}
    <form action="{{ route('admin.import.process') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">

        <div class="d-flex align-items-end gap-3">
            <div class="flex-grow-1">
                <label class="form-label fw-semibold">Select CSV File</label>
                <input type="file" name="file" class="form-control" accept=".csv,.txt" required>
            </div>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-cloud-upload"></i> Import
            </button>
        </div>
        <small class="text-muted mt-1 d-block">Max 5MB. First row must be the column headers.</small>
    </form>
</div>

@extends('layouts.main')

@section('title', 'AI Measurement Analysis')
@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">AI Measurement Analysis</h2>
                <p class="text-muted mb-0">Upload up to 4 body images for AI-powered measurement extraction.</p>
            </div>
            <a href="{{ route('ai_measurement.create') }}" class="btn btn-warning">
                <i class="fa-solid fa-plus me-1"></i> New Analysis
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Filters -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('ai_measurement.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label small">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                    <div class="col-12 col-md-3 d-grid">
                        <a href="{{ route('ai_measurement.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        @if ($analyses->count())
            <div class="table-responsive">
                <table class="table table-striped align-middle shadow-sm">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th>#</th>
                            <th>Images</th>
                            <th>Provider / Model</th>
                            <th>Status</th>
                            <th>Confidence</th>
                            <th>Approved</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($analyses as $analysis)
                            <tr>
                                <td>{{ $loop->iteration + $analyses->firstItem() - 1 }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        @foreach ($analysis->image_urls as $url)
                                            <img src="{{ $url }}" alt="Analysis image" class="rounded" width="30" height="30"
                                                style="object-fit: cover; border: 1px solid #dee2e6;">
                                        @endforeach
                                        @if (count($analysis->image_urls) < 4)
                                            <span class="badge bg-light text-dark border">+{{ 4 - count($analysis->image_urls) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong>{{ optional($analysis->aiProvider)->name ?? 'N/A' }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $analysis->model_name }}</small>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $badgeClass = match ($analysis->status) {
                                            'completed' => 'bg-success',
                                            'failed' => 'bg-danger',
                                            default => 'bg-warning text-dark',
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($analysis->status) }}</span>
                                </td>
                                <td>
                                    @if ($analysis->confidence_score)
                                        {{ number_format($analysis->confidence_score * 100, 1) }}%
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($analysis->is_approved)
                                        <span class="badge bg-success">Yes</span>
                                    @else
                                        <span class="badge bg-secondary">No</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-light border-0" type="button" data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('ai_measurement.show', $analysis) }}">
                                                    <i class="fa fa-eye me-2 text-info"></i> View Details
                                                </a>
                                            </li>
                                            @if (auth()->user()->is_super_admin || in_array(auth()->user()->role, ['admin', 'staff'], true))
                                                @if ($analysis->status === 'completed' && !$analysis->is_approved)
                                                    <li>
                                                        <form action="{{ route('ai_measurement.approve', $analysis) }}" method="POST"
                                                            onsubmit="return confirm('Approve this analysis for use in order form?')">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item text-success">
                                                                <i class="fa fa-check me-2"></i> Approve for Order
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                            @endif
                                            @can('delete', $analysis)
                                                <li>
                                                    <form action="{{ route('ai_measurement.destroy', $analysis) }}" method="POST"
                                                        onsubmit="return confirm('Delete this analysis?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="fa fa-trash me-2"></i> Delete
                                                        </button>
                                                    </form>
                                                </li>
                                            @endcan
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $analyses->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="fa-solid fa-ruler-combined fa-3x text-muted mb-3"></i>
                <h5>No measurement analyses found.</h5>
                <p class="text-muted">Upload body images to get AI-powered measurements.</p>
                <a href="{{ route('ai_measurement.create') }}" class="btn btn-warning">New Analysis</a>
            </div>
        @endif
    </div>
@endsection

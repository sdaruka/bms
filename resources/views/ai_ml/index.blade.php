@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">AI / ML Model Integration</h2>
                <p class="text-muted mb-0">Test multiple AI/ML models on user profile images and store results in the database.</p>
            </div>
            <a href="{{ route('ai_ml.create') }}" class="btn btn-warning">
                <i class="fa-solid fa-plus me-1"></i> New Model Test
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
                <form method="GET" action="{{ route('ai_ml.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label small">Model</label>
                        <select name="model" class="form-select form-select-sm">
                            <option value="">All Models</option>
                            @foreach ($models as $key => $model)
                                <option value="{{ $key }}" {{ request('model') === $key ? 'selected' : '' }}>
                                    {{ $model['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                    <div class="col-12 col-md-3 d-grid">
                        <a href="{{ route('ai_ml.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        @if ($tests->count())
            <div class="table-responsive">
                <table class="table table-striped align-middle shadow-sm">
                    <thead class="bg-dark text-white">
                        <tr>
                            <th>#</th>
                            <th>Image</th>
                            <th>Model</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Confidence</th>
                            <th>Time (ms)</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tests as $test)
                            <tr>
                                <td>{{ $loop->iteration + $tests->firstItem() - 1 }}</td>
                                <td>
                                    <img src="{{ $test->image_url }}" alt="Test image" class="rounded" width="40" height="40"
                                        style="object-fit: cover; border: 1px solid #dee2e6;">
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark">{{ $test->model_name }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ ucfirst($test->model_provider) }}</span>
                                </td>
                                <td>
                                    @php
                                        $badgeClass = match ($test->status) {
                                            'completed' => 'bg-success',
                                            'failed' => 'bg-danger',
                                            default => 'bg-warning text-dark',
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ ucfirst($test->status) }}</span>
                                </td>
                                <td>
                                    @if ($test->confidence_score)
                                        {{ number_format($test->confidence_score * 100, 1) }}%
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $test->processing_time_ms ?? '-' }}
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-light border-0" type="button" data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('ai_ml.show', $test) }}">
                                                    <i class="fa fa-eye me-2 text-info"></i> View Details
                                                </a>
                                            </li>
                                            @if ($test->status === 'failed' || $test->status === 'completed')
                                                <li>
                                                    <form action="{{ route('ai_ml.rerun', $test) }}" method="POST"
                                                        onsubmit="return confirm('Re-run this model test?')">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item text-warning">
                                                            <i class="fa fa-redo me-2"></i> Re-run
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                            @can('delete', $test)
                                                <li>
                                                    <form action="{{ route('ai_ml.destroy', $test) }}" method="POST"
                                                        onsubmit="return confirm('Delete this AI model test?')">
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
                {{ $tests->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="fa-solid fa-robot fa-3x text-muted mb-3"></i>
                <h5>No AI model tests found.</h5>
                <p class="text-muted">Create a new test to start evaluating AI/ML models.</p>
                <a href="{{ route('ai_ml.create') }}" class="btn btn-warning">Create New Test</a>
            </div>
        @endif
    </div>
@endsection

@extends('layouts.main')

@section('title', 'Analysis Results')
@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">Analysis Results</h2>
                <p class="text-muted mb-0">AI measurement analysis for <strong>{{ optional($analysis->aiProvider)->name ?? 'N/A' }}</strong>.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('ai_measurement.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                </a>
            </div>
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

        @if ($analysis->status === 'failed')
            <div class="card border-danger shadow-sm mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>Analysis Failed</h5>
                </div>
                <div class="card-body">
                    <p>{{ $analysis->error_message }}</p>
                </div>
            </div>
        @endif

        <!-- Header cards -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Provider</h6>
                        <h5 class="mb-0">{{ optional($analysis->aiProvider)->name ?? 'N/A' }}</h5>
                        <span class="badge bg-secondary">{{ $analysis->model_name }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Status</h6>
                        @php
                            $badgeClass = match ($analysis->status) {
                                'completed' => 'bg-success',
                                'failed' => 'bg-danger',
                                default => 'bg-warning text-dark',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }} fs-6">{{ ucfirst($analysis->status) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Confidence</h6>
                        @if ($analysis->confidence_score)
                            <h5 class="mb-0">{{ number_format($analysis->confidence_score * 100, 1) }}%</h5>
                        @else
                            <h5 class="mb-0 text-muted">-</h5>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Approved</h6>
                        @if ($analysis->is_approved)
                            <span class="badge bg-success fs-6">Yes</span>
                            <br>
                            <small class="text-muted">{{ $analysis->approvedByUser->name ?? 'N/A' }}</small>
                        @else
                            <span class="badge bg-secondary fs-6">No</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Images -->
            <div class="col-12 col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h6 class="mb-0">Uploaded Images</h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            @foreach ($analysis->image_urls as $url)
                                <div class="col-12 col-md-6">
                                    <img src="{{ $url }}" alt="Analysis image" class="img-fluid rounded shadow"
                                        style="max-height: 200px; object-fit: cover; width: 100%;">
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="card-footer text-muted small">
                        Uploaded by: {{ $analysis->user->name ?? 'Unknown' }} ·
                        {{ $analysis->created_at->format('M d, Y H:i') }}
                    </div>
                </div>
            </div>

            <!-- Extracted Measurements -->
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Extracted Measurements</h6>
                        @if (auth()->user()->is_super_admin || in_array(auth()->user()->role, ['admin', 'staff'], true))
                            @if ($analysis->status === 'completed' && !$analysis->is_approved)
                                <form action="{{ route('ai_measurement.approve', $analysis) }}" method="POST"
                                    onsubmit="return confirm('Approve this analysis for use in order form?')"
                                    class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">
                                        <i class="fa fa-check me-1"></i> Approve for Order
                                    </button>
                                </form>
                            @elseif ($analysis->is_approved)
                                <span class="badge bg-success">Approved</span>
                            @endif
                        @endif
                    </div>
                    <div class="card-body">
                        @if ($analysis->extracted_measurements && count($analysis->extracted_measurements) > 0)
                            @php
                                $data = $analysis->extracted_measurements;
                            @endphp

                            {{-- Measurements --}}
                            @if (isset($data['measurements_cm']) && is_array($data['measurements_cm']))
                                <div class="col-12 mb-4">
                                    <h6 class="text-muted small mb-2">Body Measurements (cm)</h6>
                                    <table class="table table-sm table-bordered">
                                        <thead class="bg-light">
                                            <tr>
                                                <th>Measurement</th>
                                                <th class="text-end">Value (cm)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($data['measurements_cm'] as $key => $value)
                                                <tr>
                                                    <td>{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                                    <td class="text-end">
                                                        @if ($value !== null)
                                                            {{ number_format($value, 1) }}
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            {{-- Other extracted fields --}}
                            @foreach ($data as $key => $value)
                                @if (!in_array($key, ['measurements_cm', 'keypoints', 'keypoints_detected']))
                                    <div class="col-12 mb-2">
                                        <span class="text-muted small">{{ ucfirst(str_replace('_', ' ', $key)) }}:</span>
                                        <div class="bg-light p-2 rounded">
                                            @if (is_array($value))
                                                <pre class="small mb-0">{{ json_encode($value, JSON_PRETTY_PRINT) }}</pre>
                                            @else
                                                {{ $value }}
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2"></i>
                                <p class="mb-0">No extracted measurements available.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Raw Response (collapsible) -->
        @if ($analysis->raw_response)
            <div class="card shadow-sm mt-4">
                <div class="card-header">
                    <button class="btn btn-link text-muted p-0" data-bs-toggle="collapse" data-bs-target="#rawResponse">
                        <i class="fa-solid fa-code me-1"></i> Raw AI Response
                    </button>
                </div>
                <div class="collapse" id="rawResponse">
                    <div class="card-body">
                        <pre class="small bg-light p-3 rounded overflow-auto">{{ json_encode($analysis->raw_response, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            </div>
        @endif

        @can('delete', $analysis)
            <div class="mt-4">
                <form action="{{ route('ai_measurement.destroy', $analysis) }}" method="POST"
                    onsubmit="return confirm('Delete this analysis and its images?')"
                    class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-trash me-1"></i> Delete Analysis
                    </button>
                </form>
            </div>
        @endcan
    </div>
@endsection

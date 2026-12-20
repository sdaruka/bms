@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">Model Test Results</h2>
                <p class="text-muted mb-0">Detailed results for AI model test <strong>{{ $aiModelTest->model_name }}</strong>.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('ai_ml.index') }}" class="btn btn-outline-secondary">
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

        <!-- Header cards -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Model</h6>
                        <h5 class="mb-0">{{ $aiModelTest->model_name }}</h5>
                        <span class="badge bg-secondary">{{ ucfirst($aiModelTest->model_provider) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Status</h6>
                        @php
                            $badgeClass = match ($aiModelTest->status) {
                                'completed' => 'bg-success',
                                'failed' => 'bg-danger',
                                default => 'bg-warning text-dark',
                            };
                        @endphp
                        <span class="badge {{ $badgeClass }} fs-6">{{ ucfirst($aiModelTest->status) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Confidence</h6>
                        @if ($aiModelTest->confidence_score)
                            <h5 class="mb-0">{{ number_format($aiModelTest->confidence_score * 100, 1) }}%</h5>
                        @else
                            <h5 class="mb-0 text-muted">-</h5>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body text-center">
                        <h6 class="text-muted small mb-1">Processing Time</h6>
                        <h5 class="mb-0">{{ $aiModelTest->processing_time_ms ?? '-' }} ms</h5>
                    </div>
                </div>
            </div>
        </div>

        @if ($aiModelTest->status === 'failed')
            <div class="card border-danger shadow-sm mb-4">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>Error</h5>
                </div>
                <div class="card-body">
                    <p>{{ $aiModelTest->error_message }}</p>
                    @can('update', $aiModelTest)
                        <form action="{{ route('ai_ml.rerun', $aiModelTest) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm">
                                <i class="fa fa-redo me-1"></i> Re-run Test
                            </button>
                        </form>
                    @endcan
                </div>
            </div>
        @endif

        <div class="row g-4">
            <!-- Image -->
            <div class="col-12 col-lg-5">
                <div class="card shadow-sm h-100">
                    <div class="card-header">
                        <h6 class="mb-0">Uploaded Image</h6>
                    </div>
                    <div class="card-body text-center">
                        <img src="{{ $aiModelTest->image_url }}" alt="Test image" class="img-fluid rounded shadow"
                            style="max-height: 400px; object-fit: contain;">
                        @if ($aiModelTest->image_url)
                            <a href="{{ $aiModelTest->image_url }}" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                <i class="fa-solid fa-expand me-1"></i> View Full Size
                            </a>
                        @endif
                    </div>
                    <div class="card-footer text-muted small">
                        Uploaded by: {{ $aiModelTest->user->name ?? 'Unknown' }} ·
                        {{ $aiModelTest->created_at->format('M d, Y H:i') }}
                    </div>
                </div>
            </div>

            <!-- Extracted Data -->
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Extracted Data</h6>
                        @can('delete', $aiModelTest)
                            <form action="{{ route('ai_ml.destroy', $aiModelTest) }}" method="POST"
                                onsubmit="return confirm('Delete this test?')"
                                class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fa fa-trash me-1"></i> Delete
                                </button>
                            </form>
                        @endcan
                    </div>
                    <div class="card-body">
                        @if ($aiModelTest->extracted_data && count($aiModelTest->extracted_data) > 0)
                            <div class="row g-3">
                                @php
                                    $data = $aiModelTest->extracted_data;
                                @endphp

                                {{-- Measurements --}}
                                @if (isset($data['measurements_cm']) && is_array($data['measurements_cm']))
                                    <div class="col-12">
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

                                {{-- Keypoints --}}
                                @if (isset($data['keypoints']) && is_array($data['keypoints']))
                                    <div class="col-12">
                                        <h6 class="text-muted small mb-2">Pose Keypoints Detected: {{ $data['keypoints_detected'] ?? count($data['keypoints']) }}</h6>
                                        <table class="table table-sm table-bordered">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th>Keypoint</th>
                                                    <th class="text-end">X</th>
                                                    <th class="text-end">Y</th>
                                                    <th class="text-end">Confidence</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($data['keypoints'] as $name => $point)
                                                    <tr>
                                                        <td>{{ ucfirst(str_replace('_', ' ', $name)) }}</td>
                                                        <td class="text-end">{{ isset($point['x']) ? number_format($point['x'], 3) : '-' }}</td>
                                                        <td class="text-end">{{ isset($point['y']) ? number_format($point['y'], 3) : '-' }}</td>
                                                        <td class="text-end">{{ isset($point['confidence']) ? number_format($point['confidence'], 2) : '-' }}</td>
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
                            </div>
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2"></i>
                                <p class="mb-0">No extracted data available.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Raw Response (collapsible) -->
        @if ($aiModelTest->raw_response)
            <div class="card shadow-sm mt-4">
                <div class="card-header">
                    <button class="btn btn-link text-muted p-0" data-bs-toggle="collapse" data-bs-target="#rawResponse">
                        <i class="fa-solid fa-code me-1"></i> Raw Model Response
                    </button>
                </div>
                <div class="collapse" id="rawResponse">
                    <div class="card-body">
                        <pre class="small bg-light p-3 rounded overflow-auto">{{ json_encode($aiModelTest->raw_response, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            </div>
        @endif

        <!-- Input Parameters -->
        @if ($aiModelTest->input_parameters && count($aiModelTest->input_parameters) > 0)
            <div class="card shadow-sm mt-3">
                <div class="card-header">
                    <h6 class="mb-0">Input Parameters</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tbody>
                            @foreach ($aiModelTest->input_parameters as $key => $value)
                                <tr>
                                    <td class="text-muted small">{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                    <td class="text-end">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection

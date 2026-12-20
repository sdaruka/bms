@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">New AI Model Test</h2>
                <p class="text-muted mb-0">Upload an image and select an AI/ML model to test. Results are stored in the database.</p>
            </div>
            <a href="{{ route('ai_ml.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Tests
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row justify-content-center">
            <div class="col-12 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fa-solid fa-robot me-2"></i>Configure Model Test</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('ai_ml.store') }}" enctype="multipart/form-data">
                            @csrf

                            <div class="mb-3">
                                <label for="image" class="form-label">Profile Image <span class="text-danger">*</span></label>
                                <input type="file" name="image" id="image" class="form-control" accept="image/*" required>
                                @error('image')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Upload a user profile picture or full-body photo for pose/measurement analysis.</div>
                            </div>

                            <div class="mb-3">
                                <label for="model_name" class="form-label">AI/ML Model <span class="text-danger">*</span></label>
                                <select name="model_name" id="model_name" class="form-select" required>
                                    <option value="">Select a model</option>
                                    @foreach ($models as $key => $model)
                                        <option value="{{ $key }}">
                                            {{ $model['name'] }} <small class="text-muted d-block">({{ $model['provider'] }})</small>
                                        </option>
                                    @endforeach
                                </select>
                                @error('model_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <p class="form-text small" id="modelDescription"></p>
                            </div>

                            <div class="mb-3">
                                <label for="confidence_threshold" class="form-label">Confidence Threshold</label>
                                <input type="number" name="confidence_threshold" id="confidence_threshold"
                                    class="form-control" min="0" max="1" step="0.05" value="0.5">
                                <div class="form-text">Minimum confidence for keypoint detection (0.0 - 1.0).</div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-warning w-auto">
                                    <i class="fa-solid fa-robot me-1"></i> Run Model Test
                                </button>
                                <a href="{{ route('ai_ml.index') }}" class="btn btn-outline-secondary w-auto">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fa-solid fa-info-circle me-1"></i> Available Models</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach ($models as $key => $model)
                                <div class="col-12 col-md-6 mb-3">
                                    <div class="card h-100 border-{{ $key === 'mock-pose-model' ? 'warning' : 'secondary' }}">
                                        <div class="card-body">
                                            <h6 class="card-title">{{ $model['name'] }}</h6>
                                            <p class="card-text small text-muted">{{ $model['description'] }}</p>
                                            <span class="badge bg-{{ $key === 'mock-pose-model' ? 'warning' : 'info' }} text-dark">
                                                {{ ucfirst($model['provider']) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const modelDescriptions = @json($models);
        const modelSelect = document.getElementById('model_name');
        const modelDesc = document.getElementById('modelDescription');

        modelSelect.addEventListener('change', function () {
            const key = this.value;
            const model = modelDescriptions[key];
            if (model) {
                modelDesc.textContent = model.description;
            } else {
                modelDesc.textContent = '';
            }
        });

        // Initialize description on load
        if (modelSelect.value) {
            const model = modelDescriptions[modelSelect.value];
            if (model) {
                modelDesc.textContent = model.description;
            }
        }
    </script>
@endsection

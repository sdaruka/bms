@extends('layouts.main')

@section('title', 'New AI Measurement Analysis')
@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">New AI Measurement Analysis</h2>
                <p class="text-muted mb-0">Upload up to 4 body images. The AI will analyze them and extract body measurements.</p>
            </div>
            <a href="{{ route('ai_measurement.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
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
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fa-solid fa-robot me-2"></i>Upload & Analyze</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('ai_measurement.store') }}" enctype="multipart/form-data">
                            @csrf

                            <div class="mb-3">
                                <label for="ai_provider_id" class="form-label">AI Provider <span class="text-danger">*</span></label>
                                <select name="ai_provider_id" id="ai_provider_id" class="form-select" required>
                                    <option value="">Select a provider</option>
                                    @foreach ($providers as $provider)
                                        <option data-models="{{ json_encode($provider->default_models ?? []) }}" value="{{ $provider->id }}" {{ old('ai_provider_id') === $provider->id ? 'selected' : '' }}>
                                            {{ $provider->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('ai_provider_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Select an active AI provider configured by the super admin.</div>
                            </div>

                            <div class="mb-3">
                                <label for="model_name" class="form-label">Model Name <span class="text-danger">*</span></label>
                                <select id="stored_model_choice" class="form-select mb-2" aria-label="Choose a saved model" disabled><option value="">Select a provider first</option></select>
                                <input type="text" name="model_name" id="model_name" class="form-control"
                                    value="{{ old('model_name') }}" placeholder="e.g. gpt-4o, gemini-pro-vision" required>
                                <div class="form-text">Choose a saved model or enter a model name. Use an image-capable model.</div>
                                @error('model_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="images" class="form-label">Body Images <span class="text-danger">*</span></label>
                                <input type="file" name="images[]" id="images" class="form-control" accept="image/*"
                                    multiple required>
                                <div class="form-text">Upload up to 4 body images (front, back, side, etc.). Max 4MB each.</div>
                                <div id="imagePreview" class="row mt-2"></div>
                                @error('images')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="confidence_threshold" class="form-label">Confidence Threshold</label>
                                <input type="number" name="confidence_threshold" id="confidence_threshold"
                                    class="form-control" min="0" max="1" step="0.05" value="0.5">
                                <div class="form-text">Minimum confidence for measurement extraction (0.0 - 1.0).</div>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-warning w-auto">
                                    <i class="fa-solid fa-robot me-1"></i> Analyze Measurements
                                </button>
                                <a href="{{ route('ai_measurement.index') }}" class="btn btn-outline-secondary w-auto">Cancel</a>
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
                        <h6 class="mb-0"><i class="fa-solid fa-info-circle me-1"></i> How it works</h6>
                    </div>
                    <div class="card-body">
                        <ol class="list-unstyled">
                            <li class="mb-2"><i class="fa-solid fa-circle-info text-primary me-2"></i> <strong>Upload:</strong> Select up to 4 body images (front, back, side views).</li>
                            <li class="mb-2"><i class="fa-solid fa-circle-info text-primary me-2"></i> <strong>Analyze:</strong> The AI provider extracts body measurements in centimeters.</li>
                            <li class="mb-2"><i class="fa-solid fa-circle-info text-primary me-2"></i> <strong>Review:</strong> Admin/staff reviews and approves the extracted measurements.</li>
                            <li class="mb-2"><i class="fa-solid fa-circle-info text-primary me-2"></i> <strong>Use:</strong> Approved measurements can be used when creating orders.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('images').addEventListener('change', function (e) {
            const container = document.getElementById('imagePreview');
            container.innerHTML = '';
            const files = Array.from(e.target.files);

            if (files.length > 4) {
                alert('Maximum 4 images allowed.');
                e.target.value = '';
                return;
            }

            files.forEach((file, index) => {
                if (!file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = function (event) {
                    const img = document.createElement('img');
                    img.src = event.target.result;
                    img.className = 'rounded border';
                    img.style.width = '100px';
                    img.style.height = '100px';
                    img.style.objectFit = 'cover';
                    img.style.marginRight = '8px';
                    container.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
        const providerSelect = document.getElementById('ai_provider_id');
        const modelChoice = document.getElementById('stored_model_choice');
        const modelInput = document.getElementById('model_name');
        function updateModelChoices(preserveInput = false) {
            const previousChoice = modelChoice.value;
            if (!preserveInput && previousChoice && modelInput.value === previousChoice) modelInput.value = '';
            const providerOption = providerSelect.selectedOptions[0];
            let storedModels = [];
            try { storedModels = JSON.parse(providerOption?.dataset.models || '[]'); } catch (error) { storedModels = []; }
            const models = Array.isArray(storedModels) ? storedModels.filter(model => typeof model === 'string' && model.trim() !== '') : [];
            const prompt = !providerSelect.value ? 'Select a provider first' : (models.length ? 'Choose a saved model' : 'No saved models for this provider');
            modelChoice.replaceChildren(new Option(prompt, ''));
            models.forEach(model => modelChoice.add(new Option(model, model)));
            modelChoice.disabled = models.length === 0;
            if (models.includes(modelInput.value)) modelChoice.value = modelInput.value;
        }
        providerSelect.addEventListener('change', () => updateModelChoices());
        modelChoice.addEventListener('change', () => { modelInput.value = modelChoice.value; });
        modelInput.addEventListener('input', () => { if (modelChoice.value !== modelInput.value) modelChoice.value = ''; });
        updateModelChoices(true);
    </script>
@endsection

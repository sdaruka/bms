@extends('layouts.main')

@section('title', 'Edit AI Provider')
@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">Edit AI Provider</h2>
                <p class="text-muted mb-0">Update configuration for <strong>{{ $aiProvider->name }}</strong>.</p>
            </div>
            <a href="{{ route('super_admin.ai_providers.index') }}" class="btn btn-outline-secondary">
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
            <div class="col-12 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fa-solid fa-pen me-2"></i>Edit Provider</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('super_admin.ai_providers.update', $aiProvider) }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="name" class="form-label">Provider Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control"
                                    value="{{ old('name', $aiProvider->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="provider_key" class="form-label">Provider Key <span class="text-danger">*</span></label>
                                <input type="text" name="provider_key" id="provider_key" class="form-control"
                                    value="{{ old('provider_key', $aiProvider->provider_key) }}" required>
                                <div class="form-text">Unique identifier used internally.</div>
                                @error('provider_key')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="base_url" class="form-label">Base URL</label>
                                <input type="url" name="base_url" id="base_url" class="form-control"
                                    value="{{ old('base_url', $aiProvider->base_url) }}" placeholder="https://api.example.com/v1">
                                <div class="form-text">API base endpoint for this provider.</div>
                                @error('base_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="api_key" class="form-label">API Key</label>
                                <input type="password" name="api_key" id="api_key" class="form-control"
                                    placeholder="••••••••••••••••">
                                <div class="form-text">Leave blank to keep the existing encrypted key.</div>
                                @error('api_key')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="default_models" class="form-label">Default Models</label>
                                <div class="input-group">
                                    <input type="text" name="default_models" id="default_models" class="form-control"
                                        value="{{ old('default_models', $aiProvider->default_models ? implode(', ', $aiProvider->default_models) : '') }}"
                                        placeholder="e.g. gpt-4o, gpt-4-vision-preview">
                                    <button type="button" class="btn btn-outline-secondary" id="fetchModelsBtn"
                                        data-url="{{ route('super_admin.ai_providers.fetch_models') }}"
                                        data-csrf="{{ csrf_token() }}"
                                        data-provider-key="{{ old('provider_key', $aiProvider->provider_key) }}"
                                        data-base-url="{{ old('base_url', $aiProvider->base_url) }}"
                                        data-api-key="">
                                        <i class="fa-solid fa-arrows-rotate me-1"></i> Fetch
                                    </button>
                                </div>
                                <div class="form-text">Comma-separated list of default model names. Click <strong>Fetch</strong> to retrieve available models from the provider's API.</div>
                                @error('default_models')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1"
                                    {{ old('is_active', $aiProvider->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Active</label>
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-warning w-auto">
                                    <i class="fa-solid fa-save me-1"></i> Update Provider
                                </button>
                                <a href="{{ route('super_admin.ai_providers.index') }}" class="btn btn-outline-secondary w-auto">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('fetchModelsBtn').addEventListener('click', async function () {
            const btn = this;
            const originalHtml = btn.innerHTML;
            const input = document.getElementById('default_models');
            const providerKey = document.getElementById('provider_key')?.value;
            const baseUrl = document.getElementById('base_url')?.value;
            const apiKey = btn.dataset.apiKey || document.getElementById('api_key')?.value;

            if (!providerKey) {
                alert('Please select a provider key first.');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-1"></i> Fetching...';

            try {
                const response = await fetch(btn.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': btn.dataset.csrf,
                    },
                    body: JSON.stringify({
                        provider_key: providerKey,
                        base_url: baseUrl,
                        api_key: apiKey,
                    }),
                });

                const data = await response.json();

                if (data.success && data.models && data.models.length) {
                    const models = data.models.filter(Boolean).join(', ');
                    input.value = models ? (input.value ? input.value + ', ' + models : models) : input.value;
                    btn.classList.replace('btn-outline-secondary', 'btn-success');
                    btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Fetched';
                    setTimeout(() => {
                        btn.classList.replace('btn-success', 'btn-outline-secondary');
                        btn.innerHTML = originalHtml;
                    }, 2000);
                } else {
                    alert(data.message || 'No models returned from provider.');
                    btn.innerHTML = originalHtml;
                }
            } catch (error) {
                alert('Failed to fetch models: ' + error.message);
                btn.innerHTML = originalHtml;
            } finally {
                btn.disabled = false;
            }
        });
    </script>
@endsection

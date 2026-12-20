@extends('layouts.main')

@section('title', 'AI Providers')
@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold">AI Providers</h2>
                <p class="text-muted mb-0">Manage AI providers for measurement analysis. API keys are stored encrypted in the database.</p>
            </div>
            <a href="{{ route('super_admin.ai_providers.create') }}" class="btn btn-warning">
                <i class="fa-solid fa-plus me-1"></i> Add Provider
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
@if ($errors->any()) <div class="alert alert-danger" role="alert"><strong>Could not save provider.</strong><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif

        <!-- Filters -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('super_admin.ai_providers.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label small">Search</label>
                        <input type="text" name="search" class="form-control form-control-sm"
                            value="{{ request('search') }}" placeholder="Provider name or key">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small">Status</label>
                        <select name="is_active" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                    <div class="col-12 col-md-3 d-grid">
                        <a href="{{ route('super_admin.ai_providers.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        @if ($providers->count())
            <div class="row g-3">
                @foreach ($providers as $provider)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header"><strong>{{ $provider->name }}</strong> <span class="badge bg-info text-dark">{{ $provider->provider_key }}</span></div>
                        <div class="card-body">
                            <form action="{{ route('super_admin.ai_providers.update', $provider) }}" method="POST" class="provider-card-form">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $provider->name }}">
                                <input type="hidden" name="provider_key" value="{{ $provider->provider_key }}">
                                <div class="mb-3"><label class="form-label" for="base_{{ $provider->id }}">Base URL</label><input class="form-control" type="url" id="base_{{ $provider->id }}" name="base_url" value="{{ $provider->base_url }}"></div>
                                <div class="mb-3"><label class="form-label" for="key_{{ $provider->id }}">API key</label><input class="form-control" type="password" id="key_{{ $provider->id }}" name="api_key" autocomplete="new-password" placeholder="Leave blank to keep current key"></div>
                                <div class="mb-3"><label class="form-label" for="models_{{ $provider->id }}">Default models</label><input class="form-control" id="models_{{ $provider->id }}" name="default_models" value="{{ implode(', ', $provider->default_models ?? []) }}"><div class="form-text">Comma-separated model IDs</div></div>
                                <div class="mb-3"><button type="button" class="btn btn-outline-secondary fetch-models" data-url="{{ route('super_admin.ai_providers.fetch_models') }}" data-csrf="{{ csrf_token() }}">Refresh models</button></div>
                                <div class="mb-3"><label class="form-label" for="available_{{ $provider->id }}">Available models</label><select class="form-select available-models" id="available_{{ $provider->id }}"><option value="">Fetch models, then select one to add</option></select><div class="form-text fetch-status" aria-live="polite"></div></div>
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="active_{{ $provider->id }}" {{ $provider->is_active ? 'checked' : '' }}><label class="form-check-label" for="active_{{ $provider->id }}">Enabled</label></div>
                                <button type="submit" class="btn btn-warning">Save</button> <a class="btn btn-outline-secondary" href="{{ route('super_admin.ai_providers.edit', $provider) }}">Edit details</a>
                                </form>
                                <form action="{{ route('super_admin.ai_providers.destroy', $provider) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this AI provider?')">@csrf @method('DELETE')<button type="submit" class="btn btn-outline-danger btn-sm">Delete</button></form>
                                </div>
                                </div>
                                </div>
                                @endforeach
                                </div>

            <div class="mt-3">
                {{ $providers->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="fa-solid fa-robot fa-3x text-muted mb-3"></i>
                <h5>No AI providers found.</h5>
                <p class="text-muted">Add your first AI provider to enable measurement analysis.</p>
                <a href="{{ route('super_admin.ai_providers.create') }}" class="btn btn-warning">Add Provider</a>
            </div>
        @endif
    </div>
<script>
    document.querySelectorAll('.provider-card-form').forEach((form) => {
        const button = form.querySelector('.fetch-models');
        const select = form.querySelector('.available-models');
        const status = form.querySelector('.fetch-status');
        const models = form.elements.default_models;
        select.addEventListener('change', () => {
            if (!select.value) return;
            const values = models.value.split(',').map(item => item.trim()).filter(Boolean);
            if (!values.includes(select.value)) values.push(select.value);
            models.value = values.join(', ');
            select.value = '';
});
        button.addEventListener('click', () => {
            button.disabled = true;
            status.textContent = 'Fetching models...';
            fetch(button.dataset.url, {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': button.dataset.csrf}, body: JSON.stringify({provider_key: form.elements.provider_key.value, base_url: form.elements.base_url.value, api_key: form.elements.api_key.value})})
            .then(async response => { const data = await response.json(); if (!response.ok || !data.success || !Array.isArray(data.models)) throw new Error(data.message || 'Could not fetch models.'); return data.models; })
            .then(list => { select.replaceChildren(new Option('Select a model to add', '')); list.filter(Boolean).forEach(model => select.add(new Option(model, model))); status.textContent = `${list.length} models returned`; })
            .catch(error => { status.textContent = error.message || 'Fetch failed.'; })
            .finally(() => { button.disabled = false; });

        });
    });
    </script>

    @endsection

    
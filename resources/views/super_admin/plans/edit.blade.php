@extends('super_admin.settings.layout')

@section('settings_content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="mb-0 fw-bold">Edit Plan: {{ $plan->name }}</h5>
            <a href="{{ route('super_admin.plans.index') }}" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to List
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <form action="{{ route('super_admin.plans.update', $plan->id) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="mb-3">
                <label class="form-label fw-bold">Plan Name</label>
                <input type="text" name="name" class="form-control" value="{{ $plan->name }}" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Billing Cycle</label>
                    <select name="billing_cycle" class="form-select" required>
                        <option value="monthly" {{ $plan->billing_cycle == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="quarterly" {{ $plan->billing_cycle == 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                        <option value="yearly" {{ $plan->billing_cycle == 'yearly' ? 'selected' : '' }}>Yearly</option>
                        <option value="trial" {{ $plan->billing_cycle == 'trial' ? 'selected' : '' }}>Trial (One-time)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">Base Price (₹)</label>
                    <input type="number" name="base_price" class="form-control" step="0.01" min="0" value="{{ $plan->base_price }}" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Discount (%)</label>
                <input type="number" name="discount_percent" class="form-control" step="0.1" min="0" max="100" value="{{ $plan->discount_percent }}">
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold">Features</label>
                <div id="features-container">
                    @foreach($plan->features ?? [] as $feature)
                        <div class="input-group mb-2">
                            <input type="text" name="features[]" class="form-control" value="{{ $feature }}">
                            <button type="button" class="btn btn-outline-danger remove-feature"><i class="fas fa-times"></i></button>
                        </div>
                    @endforeach
                    @if(empty($plan->features))
                        <div class="input-group mb-2">
                            <input type="text" name="features[]" class="form-control" placeholder="Feature description">
                            <button type="button" class="btn btn-outline-danger remove-feature"><i class="fas fa-times"></i></button>
                        </div>
                    @endif
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="add-feature">
                    <i class="fas fa-plus me-1"></i> Add Feature
                </button>
            </div>

            <div class="mb-4 form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" {{ $plan->is_active ? 'checked' : '' }}>
                <label class="form-check-label" for="isActive">Active (Visible to users)</label>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('super_admin.plans.index') }}" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Update Plan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('add-feature').addEventListener('click', function() {
    const container = document.getElementById('features-container');
    const div = document.createElement('div');
    div.className = 'input-group mb-2';
    div.innerHTML = `
        <input type="text" name="features[]" class="form-control" placeholder="Feature description">
        <button type="button" class="btn btn-outline-danger remove-feature"><i class="fas fa-times"></i></button>
    `;
    container.appendChild(div);
});

document.addEventListener('click', function(e) {
    if (e.target.closest('.remove-feature')) {
        e.target.closest('.input-group').remove();
    }
});
</script>
@endsection

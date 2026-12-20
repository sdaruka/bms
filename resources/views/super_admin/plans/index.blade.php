@extends('super_admin.settings.layout')

@section('settings_content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold mb-0">Subscription Plans</h5>
        <p class="text-muted small">Manage pricing tiers and features.</p>
    </div>
    <a href="{{ route('super_admin.plans.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus-circle me-2"></i>Create New Plan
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

<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="bg-light">
            <tr>
                <th class="ps-4">Name</th>
                <th>Billing Cycle</th>
                <th>Price</th>
                <th>Features</th>
                <th>Status</th>
                <th class="text-end pe-4">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($plans as $plan)
                <tr>
                    <td class="ps-4 fw-bold">{{ $plan->name }}</td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($plan->billing_cycle) }}</span></td>
                    <td>
                        @if($plan->discount_percent > 0)
                            <span class="text-decoration-line-through text-muted small">₹{{ number_format($plan->base_price, 2) }}</span>
                            <span class="fw-bold text-success">₹{{ number_format($plan->final_price, 2) }}</span>
                        @else
                            <span class="fw-bold">₹{{ number_format($plan->final_price, 2) }}</span>
                        @endif
                    </td>
                    <td>
                        <small class="text-muted">{{ count($plan->features ?? []) }} features</small>
                    </td>
                    <td>
                        <form action="{{ route('super_admin.plans.toggle', $plan->id) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $plan->is_active ? 'btn-success' : 'btn-secondary' }} rounded-pill px-3">
                                {{ $plan->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    </td>
                    <td class="text-end pe-4">
                        <div class="btn-group">
                            <a href="{{ route('super_admin.plans.edit', $plan->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('super_admin.plans.destroy', $plan->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure? This cannot be undone if no subscriptions exist.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">No plans found. Create one to get started.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

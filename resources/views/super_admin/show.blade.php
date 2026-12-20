@extends('layouts.main')
@section('title', 'Company Details')

@section('content')
<div class="container-fluid">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h2 class="fw-bold">{{ $company->name }}</h2>
            <p class="text-muted">Company Details and User Management</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('super_admin.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Company Info</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        @if($company->logo)
                            <img src="{{ asset($company->logo) }}" alt="Logo" class="img-fluid rounded shadow-sm" style="max-height: 120px;">
                        @else
                            <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 120px;">
                                <i class="fas fa-building fa-4x text-muted"></i>
                            </div>
                        @endif
                    </div>
                    
                    <h5 class="fw-bold text-center mb-3">{{ $company->name }}</h5>
                    
                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Status</label>
                        <div>
                            @if($company->is_active)
                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                            @else
                                <span class="badge bg-danger"><i class="fas fa-ban me-1"></i>Suspended</span>
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Contact Person</label>
                        <p class="mb-0">{{ $company->contact_person ?? 'N/A' }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Email</label>
                        <p class="mb-0">{{ $company->email ?? 'N/A' }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Phone</label>
                        <p class="mb-0">{{ $company->phone ?? 'N/A' }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Address</label>
                        <p class="mb-0 small">{{ $company->address ?? 'N/A' }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Tax ID / GSTIN</label>
                        <p class="mb-0">{{ $company->tax_id ?? 'N/A' }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Business Type</label>
                        <p class="mb-0">{{ $company->business_type ?? 'N/A' }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted small text-uppercase fw-bold">Website</label>
                        <p class="mb-0">
                            @if($company->website)
                                <a href="{{ $company->website }}" target="_blank" class="text-decoration-none">
                                    {{ $company->website }} <i class="fas fa-external-link-alt small ms-1"></i>
                                </a>
                            @else
                                N/A
                            @endif
                        </p>
                    </div>

                    <hr>
                    <p class="small text-muted mb-3"><strong>Created At:</strong> {{ $company->created_at->format('d/m/Y H:i') }}</p>
                    
                    <div class="d-grid gap-2">
                        <a href="{{ route('super_admin.edit', $company->id) }}" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-2"></i>Edit Details
                        </a>
                        <form action="{{ route('super_admin.toggle_status', $company->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn w-100 {{ $company->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                <i class="fas {{ $company->is_active ? 'fa-ban' : 'fa-check' }} me-2"></i>
                                {{ $company->is_active ? 'Suspend Company' : 'Activate Company' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Users ({{ $users->count() }})</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Email/Phone</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                    <tr>
                                        <td>{{ $user->name }}</td>
                                        <td>{{ $user->email ?? $user->phone }}</td>
                                        <td><span class="badge bg-secondary">{{ ucfirst($user->role) }}</span></td>
                                        <td>
                                            @if($user->is_active)
                                                <span class="text-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                            @else
                                                <span class="text-danger"><i class="fas fa-times-circle me-1"></i>Inactive</span>
                                            @endif
                                        </td>
                                        <td>{{ $user->created_at->format('d/m/Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

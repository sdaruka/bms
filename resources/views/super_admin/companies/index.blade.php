@extends('super_admin.settings.layout')

@section('settings_content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="fw-bold mb-0">Company Management</h5>
        <p class="text-muted small">Manage all companies and tenants in the system.</p>
    </div>
    <a href="{{ route('super_admin.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus-circle me-2"></i>Create New Company
    </a>
</div>

@if(Session::has('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ Session::get('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="bg-light">
            <tr>
                <th class="ps-4">ID</th>
                <th>Company Name</th>
                <th>Status</th>
                <th>Users</th>
                <th>Created At</th>
                <th class="text-center pe-4">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($companies as $company)
                <tr>
                    <td class="ps-4">{{ $company->id }}</td>
                    <td>
                        <strong>{{ $company->name }}</strong>
                    </td>
                    <td>
                        @if($company->is_active)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-danger">Suspended</span>
                        @endif
                    </td>
                    <td>{{ $company->users_count }}</td>
                    <td>{{ $company->created_at ? $company->created_at->format('d/m/Y') : 'N/A' }}</td>
                    <td class="text-center pe-4">
                        <div class="btn-group">
                            <a href="{{ route('super_admin.show', $company->id) }}" class="btn btn-sm btn-outline-info" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('super_admin.edit', $company->id) }}" class="btn btn-sm btn-outline-primary" title="Edit Company">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('super_admin.toggle_status', $company->id) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $company->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" 
                                        title="{{ $company->is_active ? 'Suspend' : 'Activate' }}">
                                    <i class="fas {{ $company->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                </button>
                            </form>
                            @if($company->id != 1)
                                <form action="{{ route('super_admin.destroy', $company->id) }}" method="POST" style="display:inline;" 
                                      onsubmit="return confirm('WARNING: This will delete the company and ALL its data. Are you sure?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Company">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection

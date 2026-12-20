@extends('layouts.main')
@section('title', 'Create New Company')

@section('content')
<div class="container-fluid">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h2 class="fw-bold">Create New Company</h2>
            <p class="text-muted">Register a new tenant in the system.</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('super_admin.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Company Details</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('super_admin.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Company Name</label>
                                <input type="text" class="form-control" name="name" value="{{ old('name') }}" placeholder="Enter company name" required autofocus>
                                @error('name') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Contact Person</label>
                                <input type="text" class="form-control" name="contact_person" value="{{ old('contact_person') }}" placeholder="Full Name">
                                @error('contact_person') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Email Address</label>
                                <input type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="company@example.com">
                                @error('email') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Contact Number</label>
                                <input type="text" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="+1234567890">
                                @error('phone') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Address</label>
                            <textarea class="form-control" name="address" rows="2" placeholder="Full business address">{{ old('address') }}</textarea>
                            @error('address') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Website</label>
                                <input type="url" class="form-control" name="website" value="{{ old('website') }}" placeholder="https://example.com">
                                @error('website') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tax ID / GSTIN</label>
                                <input type="text" class="form-control" name="tax_id" value="{{ old('tax_id') }}" placeholder="Tax Registration Number">
                                @error('tax_id') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Business Type</label>
                                <input type="text" class="form-control" name="business_type" value="{{ old('business_type') }}" placeholder="e.g. Retail, Manufacturing">
                                @error('business_type') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Company Logo</label>
                                <input type="file" class="form-control" name="logo">
                                @error('logo') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg py-2">
                                <i class="fas fa-plus-circle me-2"></i>Create Company
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

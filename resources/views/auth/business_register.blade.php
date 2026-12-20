@extends('layouts.main')
@section('title', 'Register Business')

@section('content')
<div class="d-flex align-items-center justify-content-center max-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-lg">
                    <!-- Card Header -->
                    <div class="card-header text-center">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <img src="{{ asset('images/logo.png') }}" alt="Bhumis Logo" class="img-fluid" style="max-width: 4vw;">
                        </div>
                        <h6 class="fw-bold text-dark">Register Your Business</h6>
                        <p class="small text-muted">Start managing your boutique with BTMS</p>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body p-4" x-data="{ activeTab: 'phone' }">
                        @if (Session::has('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ Session::get('error') }}
                                <button type="button" class="btn-close" @click="$el.remove()"></button>
                            </div>
                        @endif

                        <!-- Tab Navigation -->
                        <div class="nav nav-tabs justify-content-around mb-2" role="tablist">
                            <button type="button"
                                class="tab-button nav-link"
                                :class="activeTab === 'phone' ? 'active' : ''"
                                @click="activeTab = 'phone'"
                                role="tab" aria-selected="true">
                                Phone
                            </button>
                            <button type="button"
                                class="tab-button nav-link"
                                :class="activeTab === 'email' ? 'active' : ''"
                                @click="activeTab = 'email'"
                                role="tab" aria-selected="false">
                                Email
                            </button>
                        </div>

                        <!-- Tab Content -->
                        <div>
                            <!-- Phone Registration Tab -->
                            <div x-show="activeTab === 'phone'" x-transition role="tabpanel">
                                <form method="POST" action="{{ route('register.business') }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Business Name</label>
                                        <input type="text" class="form-control" name="business_name" placeholder="e.g., Bhumis Boutique"
                                               required autofocus value="{{ old('business_name') }}">
                                        @error('business_name')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Company Email</label>
                                        <input type="email" class="form-control" name="company_email" placeholder="company@example.com"
                                               required value="{{ old('company_email') }}">
                                        @error('company_email')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Owner Name</label>
                                        <input type="text" class="form-control" name="name" placeholder="Your Name"
                                               required value="{{ old('name') }}">
                                        @error('name')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Phone Number</label>
                                        <input type="tel" class="form-control" name="login_field" placeholder="10-digit phone number"
                                               pattern="[0-9]{10}" maxlength="10" required value="{{ old('login_field') }}">
                                        @error('login_field')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Country Code</label>
                                        <input type="text" class="form-control" name="country_code" placeholder="+91"
                                               value="{{ old('country_code', '+91') }}">
                                        @error('country_code')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Password</label>
                                        <input type="password" class="form-control" name="password" placeholder="Min 6 characters" required>
                                        @error('password')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold">Confirm Password</label>
                                        <input type="password" class="form-control" name="repassword" placeholder="Re-enter Password" required>
                                        @error('repassword')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <button type="submit" class="btn btn-danger w-100 py-2">Register Business</button>
                                </form>
                            </div>

                            <!-- Email Registration Tab -->
                            <div x-show="activeTab === 'email'" x-transition role="tabpanel">
                                <form method="POST" action="{{ route('register.business') }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Business Name</label>
                                        <input type="text" class="form-control" name="business_name" placeholder="e.g., Bhumis Boutique"
                                               required autofocus value="{{ old('business_name') }}">
                                        @error('business_name')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Company Email</label>
                                        <input type="email" class="form-control" name="company_email" placeholder="company@example.com"
                                               required value="{{ old('company_email') }}">
                                        @error('company_email')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Owner Name</label>
                                        <input type="text" class="form-control" name="name" placeholder="Your Name"
                                               required value="{{ old('name') }}">
                                        @error('name')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Email Address</label>
                                        <input type="email" class="form-control" name="login_field" placeholder="you@example.com"
                                               required value="{{ old('login_field') }}">
                                        @error('login_field')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Password</label>
                                        <input type="password" class="form-control" name="password" placeholder="Min 6 characters" required>
                                        @error('password')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold">Confirm Password</label>
                                        <input type="password" class="form-control" name="repassword" placeholder="Re-enter Password" required>
                                        @error('repassword')
                                            <span class="text-danger small">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <button type="submit" class="btn btn-danger w-100 py-2">Register Business</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="card-footer text-center py-3">
                        <span class="text-muted">Already have an account?</span>
                        <a href="{{ url('/') }}" class="ms-2 text-decoration-none text-primary fw-semibold">Login here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

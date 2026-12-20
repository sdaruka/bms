@extends('layouts.main')

@section('title', 'Login')

@section('body_class', 'auth-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/auth-theme.css') }}">
@endpush

@section('content')
    <div class="container d-flex justify-content-center align-items-center" style="min-height: 90vh;">
        
        <div class="card shadow-lg" style="max-width: 420px; width: 100%;">
            <div class="card-header text-center">
                    <div class="text-center mb-4 ">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" style="height: 5vw;">
                    </div>
                    <h3 class="mt-3 fw-bold text-gold">Login to BoutiqueIQ</h3>
                </div>
            <div class="card-body" x-data="{
                activeTab: '{{ request()->query('tab', session('active_tab', 'phone')) }}',
                lockoutSeconds: parseInt('{{ session('lockout_seconds', 0) }}'),
                intervalId: null,

                init() {
                    // Start the countdown if lockoutSeconds is set by the backend
                    if (this.lockoutSeconds > 0) {
                        this.startCountdown();
                    }
                },

                startCountdown() {
                    if (this.lockoutSeconds > 0) {
                        this.stopCountdown(); // Clear any existing interval
                        this.intervalId = setInterval(() => {
                            if (this.lockoutSeconds > 0) {
                                this.lockoutSeconds--;
                            } else {
                                this.stopCountdown();
                                // Optional: You might want to reload the page or clear the error message here
                                // to allow the user to try again.
                            }
                        }, 1000);
                    }
                },

                stopCountdown() {
                    if (this.intervalId) {
                        clearInterval(this.intervalId);
                        this.intervalId = null;
                    }
                },
                // Clean up the interval when the component is removed
                destroy() {
                    this.stopCountdown();
                }
            }">
                

                @if (Session::has('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ Session::get('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if ($errors->has('form'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ $errors->first('form') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="nav nav-tabs nav-justified mb-3" role="tablist">
                    <button class="nav-link" :class="activeTab === 'phone' ? 'active' : ''" @click="activeTab = 'phone'"
                        type="button" role="tab">Phone</button>
                    <button class="nav-link" :class="activeTab === 'email' ? 'active' : ''" @click="activeTab = 'email'"
                        type="button" role="tab">Email</button>
                </div>

                <div>
                    {{-- Phone Login Form --}}
                    <div x-show="activeTab === 'phone'" x-transition role="tabpanel">
                        <form method="POST" action="{{ url('/login') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="login" autofocus autocomplete="off"
                                    class="form-control @error('login') is-invalid @enderror" placeholder="10-digit number"
                                    maxlength="10" required value="{{ old('phone') }}">
                                @error('login')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" autocomplete="off"
                                    class="form-control @error('password') is-invalid @enderror" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <p class="text-danger text-center mt-2" x-show="activeTab === 'phone' && lockoutSeconds > 0">
                                Please wait <span x-text="lockoutSeconds"></span> seconds.
                            </p>

                            <button class="btn btn-primary w-100" :disabled="lockoutSeconds > 0">Login with Phone</button>
                        </form>
                    </div>

                    {{-- Email Login Form --}}
                    <div x-show="activeTab === 'email'" x-transition role="tabpanel">
                        <form method="POST" action="{{ url('/login') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" autocomplete="off" name="login"
                                    class="form-control @error('login') is-invalid @enderror" required
                                    value="{{ old('login') }}">
                                @error('login')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" autocomplete="off"
                                    class="form-control @error('password') is-invalid @enderror" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <p class="text-danger text-center mt-2" x-show="activeTab === 'email' && lockoutSeconds > 0">
                                Please wait <span x-text="lockoutSeconds"></span> seconds.
                            </p>

                            <button class="btn btn-primary w-100" :disabled="lockoutSeconds > 0">Login with Email</button>
                        </form>
                    </div>
                    <a href="{{ route('google.login') }}" class="btn btn-primary w-100 mt-2">
                        <i class="fab fa-google me-2"></i> Continue with Google
                    </a>
                </div>

                <div class="d-flex justify-content-between mt-3">
                    <a href="{{ route('register.view') }}" class="text-gold">Register</a>
                    <a href="{{ url('/resetpassword') }}" class="text-gold">Forgot Password?</a>
                </div>
            </div>
        </div>
    </div>
@endsection

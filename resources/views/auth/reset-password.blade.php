@extends('layouts.main')
@section('title', 'Set New Password')

@section('content')
    <div class="container">

        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-lg">
                    <div class="card-header text-center">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" style="height: 5vw;">
                        <h3 class="fw-bold text-light mt-2">Set New Password</h3>
                    </div>
                    @error('email')
                        <div class="alert alert-danger m-3 alert-dismissible fade show" role="alert">
                            {{ $message }}
                        </div>
                    @enderror
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('password.update') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">

                            <div class="mb-3">
                                <input type="email" class="form-control" name="email" placeholder="Email Address"
                                    value="{{ $email }}" required autofocus>
                                @error('email')
                                    <div class="alert alert-danger mt-2">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <input type="password" class="form-control @error('password') is-invalid @enderror" required
                                    autocomplete="new-password" name="password" placeholder="New Password" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <input type="password"
                                    class="form-control @error('password_confirmation') is-invalid @enderror" required
                                    autocomplete="new-password" name="password_confirmation"
                                    placeholder="Confirm New Password" required>
                                @error('password_confirmation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-danger w-100 py-2">Reset Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

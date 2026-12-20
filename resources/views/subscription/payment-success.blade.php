@extends('layouts.main')

@section('title', 'Payment Successful')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            <div class="card shadow-sm">
                <div class="card-body py-5">
                    <div class="mb-4">
                        <i class="fa-solid fa-circle-check text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h2 class="fw-bold mb-3">Payment Successful!</h2>
                    <p class="text-muted mb-4">Your subscription has been activated successfully.</p>
                    
                    <div class="alert alert-light">
                        <p class="mb-1"><strong>Invoice:</strong> {{ $invoice->invoice_number }}</p>
                        <p class="mb-0"><strong>Amount:</strong> ₹{{ number_format($invoice->total, 2) }}</p>
                    </div>

                    <div class="mt-4">
                        <a href="{{ route('subscription.dashboard') }}" class="btn btn-primary me-2">
                            View Subscription
                        </a>
                        <a href="{{ route('dashboard.index') }}" class="btn btn-outline-secondary">
                            Go to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@extends('layouts.main')

@section('title', 'Checkout')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-lg">
                <div class="card-header bg-dark text-white py-3">
                    <h4 class="mb-0 fw-bold"><i class="fa-solid fa-lock me-2"></i>Secure Checkout</h4>
                </div>
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <h5 class="text-muted mb-1">Total Amount</h5>
                        <h1 class="display-4 fw-bold text-gold">₹{{ number_format($invoice->total, 2) }}</h1>
                        <p class="text-muted">Invoice #{{ $invoice->invoice_number }}</p>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-between mb-2">
                        <span>Plan</span>
                        <span class="fw-bold">{{ $invoice->subscription->plan->name }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-4">
                        <span>Billing Cycle</span>
                        <span class="fw-bold">{{ ucfirst($invoice->subscription->plan->billing_cycle) }}</span>
                    </div>

                    @if($paymentData['gateway'] === 'razorpay')
                        <button id="rzp-button1" class="btn btn-gold w-100 py-3 fw-bold fs-5">
                            Pay Now <i class="fa-solid fa-arrow-right ms-2"></i>
                        </button>
                        
                        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                        <script>
                        var options = {
                            "key": "{{ $paymentData['key_id'] }}",
                            "amount": "{{ $paymentData['amount'] }}",
                            "currency": "{{ $paymentData['currency'] }}",
                            "name": "{{ $paymentData['name'] }}",
                            "description": "{{ $paymentData['description'] }}",
                            "image": "{{ asset('images/logo.png') }}",
                            "order_id": "{{ $paymentData['order_id'] }}", 
                            "handler": function (response){
                                // Handle success
                                window.location.href = "{{ route('payment.callback') }}?razorpay_payment_id=" + response.razorpay_payment_id + "&razorpay_order_id=" + response.razorpay_order_id + "&razorpay_signature=" + response.razorpay_signature;
                            },
                            "prefill": {
                                "name": "{{ $paymentData['prefill']['name'] }}",
                                "email": "{{ $paymentData['prefill']['email'] }}",
                                "contact": "{{ $paymentData['prefill']['contact'] }}"
                            },
                            "theme": {
                                "color": "{{ $paymentData['theme']['color'] }}"
                            }
                        };
                        var rzp1 = new Razorpay(options);
                        document.getElementById('rzp-button1').onclick = function(e){
                            rzp1.open();
                            e.preventDefault();
                        }
                        </script>
                    @else
                        <div class="alert alert-danger">
                            Unsupported gateway: {{ $paymentData['gateway'] }}
                        </div>
                    @endif
                </div>
                <div class="card-footer bg-light text-center py-3">
                    <small class="text-muted"><i class="fa-solid fa-shield-halved me-1"></i> Payments are 100% secure and encrypted.</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

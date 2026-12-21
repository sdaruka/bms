@extends('layouts.main')

@section('title', 'Upgrade Subscription')

@section('content')
<div class="container-fluid py-4">
    <div class="text-center mb-5">
        <h2 class="fw-bold text-primary">Choose Your Plan</h2>
        <p class="text-muted">Select the perfect plan for your business</p>
    </div>

    <div class="row justify-content-center g-4">
        @foreach($plans as $plan)
        <div class="col-md-4">
            <div class="card shadow-sm h-100 {{ $currentSubscription && $currentSubscription->plan_id === $plan->id ? 'border-primary' : '' }}">
                <div class="card-header text-center py-4 {{ $plan->billing_cycle === 'yearly' ? 'bg-primary text-white' : 'bg-dark text-white' }}">
                    <h4 class="fw-bold mb-0">{{ $plan->name }}</h4>
                    @if($plan->discount_percent > 0)
                        <span class="badge bg-success mt-2">Save {{ $plan->discount_percent }}%</span>
                    @endif
                </div>
                <div class="card-body text-center">
                    <div class="mb-4">
                        @if($plan->base_price > 0 && $plan->discount_percent > 0)
                            <p class="text-muted text-decoration-line-through mb-0">₹{{ number_format($plan->base_price, 0) }}</p>
                        @endif
                        <h2 class="fw-bold text-primary">₹{{ number_format($plan->final_price, 0) }}</h2>
                        <p class="text-muted">
                            @if($plan->billing_cycle === 'monthly')
                                per month
                            @elseif($plan->billing_cycle === 'quarterly')
                                per quarter (₹{{ number_format($plan->final_price / 3, 0) }}/month)
                            @elseif($plan->billing_cycle === 'yearly')
                                per year (₹{{ number_format($plan->final_price / 12, 0) }}/month)
                            @endif
                        </p>
                    </div>

                    <ul class="list-unstyled text-start mb-4">
                        <li class="mb-2">
                            <i class="fa-solid fa-check text-success me-2"></i>
                            {{ $plan->features['device_limit'] ?? 'Standard' }}
                        </li>
                        <li class="mb-2">
                            <i class="fa-solid fa-check text-success me-2"></i>
                            {{ $plan->features['order_limit'] ?? 'Unlimited' }} Orders
                        </li>
                        <li class="mb-2">
                            <i class="fa-solid fa-{{ !empty($plan->features['whatsapp']) ? 'check text-success' : 'times text-muted' }} me-2"></i>
                            WhatsApp Templates
                        </li>
                        <li class="mb-2 d-flex align-items-center flex-wrap gap-1">
                            <i class="fa-solid fa-wand-magic-sparkles {{ !empty($plan->features['ai_measurement']) ? 'text-warning' : 'text-muted' }} me-1"></i>
                            <span class="{{ !empty($plan->features['ai_measurement']) ? '' : 'text-muted' }}">AI Measurements</span>
                            <span class="badge bg-warning text-dark ms-1">Coming Soon</span>
                        </li>
                        <li class="mb-2">
                            <i class="fa-solid fa-{{ !empty($plan->features['priority_support']) ? 'check text-success' : 'times text-muted' }} me-2"></i>
                            Priority Support
                        </li>
                    </ul>
                </div>
                <div class="card-footer text-center">   
                    @if($currentSubscription && $currentSubscription->plan_id === $plan->id)
                        <button class="btn btn-outline-primary w-100" disabled>Current Plan</button>
                    @else
                        <form action="{{ route('payment.initiate') }}" method="POST">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <button type="submit" class="btn btn-primary w-100">
                                {{ $currentSubscription ? 'Switch to This Plan' : 'Get Started' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="text-center mt-5">
        <p class="text-muted">All plans include customer management, measurements, and automated billing</p>
        <a href="{{ route('subscription.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
</div>
@endsection

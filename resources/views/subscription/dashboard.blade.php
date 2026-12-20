@extends('layouts.main')

@section('title', 'Subscription Dashboard')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h2 class="fw-bold mb-4">Subscription Management</h2>
        </div>
    </div>

    @if($subscription)
    <!-- Current Plan Card -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Current Plan: {{ $subscription->plan->name }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Status:</strong> 
                                <span class="badge 
                                    @if($subscription->isActive()) bg-success
                                    @elseif($subscription->isTrial()) bg-info
                                    @elseif($subscription->isInGracePeriod()) bg-warning
                                    @else bg-danger
                                    @endif">
                                    {{ ucfirst($subscription->status) }}
                                </span>
                            </p>
                            <p><strong>Price:</strong> ₹{{ number_format($subscription->plan->final_price, 2) }}</p>
                            <p><strong>Billing Cycle:</strong> {{ ucfirst($subscription->plan->billing_cycle) }}</p>
                        </div>
                        <div class="col-md-6">
                            @if($subscription->isTrial())
                                <p><strong>Trial Ends:</strong> {{ $subscription->trial_ends_at->format('d M Y') }}</p>
                                <p><strong>Days Remaining:</strong> {{ $subscription->trialDaysRemaining() }}</p>
                                <p><strong>Orders Remaining:</strong> {{ $subscription->trialOrdersRemaining() }} / 50</p>
                            @else
                                <p><strong>Current Period:</strong> {{ $subscription->current_period_start?->format('d M Y') }} - {{ $subscription->current_period_end?->format('d M Y') }}</p>
                                <p><strong>Auto-Renewal:</strong> 
                                    <span class="badge {{ $subscription->auto_renew ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $subscription->auto_renew ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-3">
                        @if(!$subscription->isTrial())
                            <form action="{{ route('subscription.toggle-auto-renew') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    {{ $subscription->auto_renew ? 'Disable' : 'Enable' }} Auto-Renewal
                                </button>
                            </form>
                            
                            <form action="{{ route('subscription.cancel') }}" method="POST" class="d-inline ms-2" onsubmit="return confirm('Are you sure you want to cancel your subscription? This cannot be undone.');">
                                @csrf
                                <input type="hidden" name="immediate" value="0">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Cancel Subscription
                                </button>
                            </form>
                        @endif
                        
                        <a href="{{ route('subscription.upgrade') }}" class="btn btn-sm btn-primary ms-2">
                            {{ $subscription->isTrial() ? 'Upgrade Now' : 'Change Plan' }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0">Quick Stats</h6>
                </div>
                <div class="card-body">
                    <p><strong>Total Invoices:</strong> {{ $invoices->count() }}</p>
                    <p><strong>Paid:</strong> {{ $invoices->where('status', 'paid')->count() }}</p>
                    <p><strong>Pending:</strong> {{ $invoices->where('status', 'pending')->count() }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Billing History -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Billing History</h5>
                </div>
                <div class="card-body">
                    @if($invoices->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invoices as $invoice)
                                <tr>
                                    <td>{{ $invoice->invoice_number }}</td>
                                    <td>{{ $invoice->created_at->format('d M Y') }}</td>
                                    <td>₹{{ number_format($invoice->total, 2) }}</td>
                                    <td>
                                        <span class="badge {{ $invoice->status === 'paid' ? 'bg-success' : 'bg-warning' }}">
                                            {{ ucfirst($invoice->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('payment.invoice.download', $invoice->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-download me-1"></i> Download
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <p class="text-muted">No invoices yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="alert alert-warning">
        <h5>No Active Subscription</h5>
        <p>You don't have an active subscription. Please choose a plan to continue.</p>
        <a href="{{ route('subscription.upgrade') }}" class="btn btn-primary">View Plans</a>
    </div>
    @endif
</div>
@endsection

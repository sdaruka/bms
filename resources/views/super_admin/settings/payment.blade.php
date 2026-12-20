@extends('super_admin.settings.layout')

@section('settings_content')
<style>
    .gateway-card {
        transition: all 0.3s ease;
        border: 1px solid #f0f0f0;
        background: #fff;
        overflow: hidden;
    }
    .gateway-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.08) !important;
        border-color: transparent;
    }
    .gateway-header {
        padding: 1.5rem;
        background: #fff;
        border-bottom: 1px solid #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .gateway-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.5rem;
        color: #fff;
        margin-right: 1rem;
    }
    .razorpay-bg { background: linear-gradient(135deg, #3395ff 0%, #0052cc 100%); }
    .phonepe-bg { background: linear-gradient(135deg, #6739b7 0%, #4527a0 100%); }
    .paytm-bg { background: linear-gradient(135deg, #00baf2 0%, #002e6e 100%); }
    
    .form-label {
        font-weight: 500;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
    }
    .form-control {
        border: 1px solid #e2e8f0;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
        border-radius: 8px;
    }
    .form-control:focus {
        border-color: #c19d53;
        box-shadow: 0 0 0 3px rgba(193, 157, 83, 0.1);
    }
    .status-badge {
        font-size: 0.75rem;
        padding: 0.35em 0.8em;
        border-radius: 20px;
        font-weight: 600;
    }
</style>

@if(session('success'))
    <div class="alert alert-success border-0 shadow-sm alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-4">
    <!-- Razorpay -->
    <div class="col-lg-4 col-md-6">
        <div class="card gateway-card h-100 shadow-sm">
            <div class="gateway-header">
                <div class="d-flex align-items-center">
                    <div class="gateway-icon razorpay-bg">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Razorpay</h5>
                        <small class="text-muted">Global Payments</small>
                    </div>
                </div>
                @if(isset($settings['razorpay']) && $settings['razorpay']->is_active)
                    <span class="badge bg-success bg-opacity-10 text-success status-badge">ACTIVE</span>
                @else
                    <span class="badge bg-secondary bg-opacity-10 text-secondary status-badge">INACTIVE</span>
                @endif
            </div>
            <div class="card-body p-4">
                <form action="{{ route('super_admin.settings.payment.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="gateway" value="razorpay">
                    
                    <div class="mb-3">
                        <label class="form-label">Key ID</label>
                        <input type="text" name="credentials[key_id]" class="form-control" 
                            value="{{ $settings['razorpay']->credentials['key_id'] ?? '' }}" placeholder="rzp_test_..." required autocomplete="off">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Key Secret</label>
                        <input type="password" name="credentials[key_secret]" class="form-control" 
                            value="{{ $settings['razorpay']->credentials['key_secret'] ?? '' }}" placeholder="••••••••••••" required autocomplete="off">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Webhook Secret</label>
                        <input type="password" name="credentials[webhook_secret]" class="form-control" 
                            value="{{ $settings['razorpay']->credentials['webhook_secret'] ?? '' }}" placeholder="••••••••••••" autocomplete="off">
                        <small class="text-muted">Required for webhook signature verification</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="razorpay_active" value="1"
                                {{ (isset($settings['razorpay']) && $settings['razorpay']->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-medium" for="razorpay_active">Enable</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" id="razorpay_default" value="1"
                                {{ (isset($settings['razorpay']) && $settings['razorpay']->is_default) ? 'checked' : '' }}>
                            <label class="form-check-label small text-muted" for="razorpay_default">Default</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 fw-medium">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <!-- PhonePe -->
    <div class="col-lg-4 col-md-6">
        <div class="card gateway-card h-100 shadow-sm">
            <div class="gateway-header">
                <div class="d-flex align-items-center">
                    <div class="gateway-icon phonepe-bg">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">PhonePe</h5>
                        <small class="text-muted">UPI & Wallet</small>
                    </div>
                </div>
                @if(isset($settings['phonepe']) && $settings['phonepe']->is_active)
                    <span class="badge bg-success bg-opacity-10 text-success status-badge">ACTIVE</span>
                @else
                    <span class="badge bg-secondary bg-opacity-10 text-secondary status-badge">INACTIVE</span>
                @endif
            </div>
            <div class="card-body p-4">
                <form action="{{ route('super_admin.settings.payment.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="gateway" value="phonepe">
                    
                    <div class="mb-3">
                        <label class="form-label">Merchant ID</label>
                        <input type="text" name="credentials[merchant_id]" class="form-control" 
                            value="{{ $settings['phonepe']->credentials['merchant_id'] ?? '' }}" placeholder="M23..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Salt Key</label>
                        <input type="password" name="credentials[salt_key]" class="form-control" 
                            value="{{ $settings['phonepe']->credentials['salt_key'] ?? '' }}" placeholder="••••••••••••" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Salt Index</label>
                        <input type="text" name="credentials[salt_index]" class="form-control" 
                            value="{{ $settings['phonepe']->credentials['salt_index'] ?? '1' }}" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="phonepe_active" value="1"
                                {{ (isset($settings['phonepe']) && $settings['phonepe']->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-medium" for="phonepe_active">Enable</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" id="phonepe_default" value="1"
                                {{ (isset($settings['phonepe']) && $settings['phonepe']->is_default) ? 'checked' : '' }}>
                            <label class="form-check-label small text-muted" for="phonepe_default">Default</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 fw-medium">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Paytm -->
    <div class="col-lg-4 col-md-6">
        <div class="card gateway-card h-100 shadow-sm">
            <div class="gateway-header">
                <div class="d-flex align-items-center">
                    <div class="gateway-icon paytm-bg">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Paytm</h5>
                        <small class="text-muted">Trusted Payments</small>
                    </div>
                </div>
                @if(isset($settings['paytm']) && $settings['paytm']->is_active)
                    <span class="badge bg-success bg-opacity-10 text-success status-badge">ACTIVE</span>
                @else
                    <span class="badge bg-secondary bg-opacity-10 text-secondary status-badge">INACTIVE</span>
                @endif
            </div>
            <div class="card-body p-4">
                <form action="{{ route('super_admin.settings.payment.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="gateway" value="paytm">
                    
                    <div class="mb-3">
                        <label class="form-label">Merchant ID</label>
                        <input type="text" name="credentials[merchant_id]" class="form-control" 
                            value="{{ $settings['paytm']->credentials['merchant_id'] ?? '' }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Merchant Key</label>
                        <input type="password" name="credentials[merchant_key]" class="form-control" 
                            value="{{ $settings['paytm']->credentials['merchant_key'] ?? '' }}" placeholder="••••••••••••" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Website</label>
                        <input type="text" name="credentials[website]" class="form-control" 
                            value="{{ $settings['paytm']->credentials['website'] ?? 'WEBSTAGING' }}" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="paytm_active" value="1"
                                {{ (isset($settings['paytm']) && $settings['paytm']->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label fw-medium" for="paytm_active">Enable</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" id="paytm_default" value="1"
                                {{ (isset($settings['paytm']) && $settings['paytm']->is_default) ? 'checked' : '' }}>
                            <label class="form-check-label small text-muted" for="paytm_default">Default</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 fw-medium">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.main')

@section('title', 'Settings')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 text-dark fw-bold">Settings</h1>
            <p class="text-muted small mb-0">Manage your application configuration and integrations.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom-0 pt-3 px-3">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('super_admin.settings.payment') ? 'active fw-bold text-dark' : 'text-muted' }}" 
                       href="{{ route('super_admin.settings.payment') }}">
                        <i class="fa-solid fa-credit-card me-2"></i>Payment Gateways
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('super_admin.plans.*') ? 'active fw-bold text-dark' : 'text-muted' }}" 
                       href="{{ route('super_admin.plans.index') }}">
                        <i class="fa-solid fa-tags me-2"></i>Subscription Plans
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('super_admin.companies.*') ? 'active fw-bold text-dark' : 'text-muted' }}" 
                       href="{{ route('super_admin.companies.index') }}">
                        <i class="fa-solid fa-building me-2"></i>Company Management
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body p-4">
            @yield('settings_content')
        </div>
    </div>
</div>
@endsection

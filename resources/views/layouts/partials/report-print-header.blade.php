@php
    $activeCompany = auth()->user()->company;
    $systemName = $activeCompany ? $activeCompany->name : 'Bhumis Tailor Management System';
    $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
    $address = $activeCompany ? $activeCompany->address : '';
    $phone = $activeCompany ? $activeCompany->phone : '';
    $email = $activeCompany ? $activeCompany->email : '';
@endphp

<div class="d-none d-print-block mb-4 border-bottom pb-3">
    <div class="row align-items-center">
        <div class="col-3">
            <img src="{{ $systemLogo }}" alt="Logo" style="max-height: 80px;">
        </div>
        <div class="col-9 text-end">
            <h2 class="fw-bold mb-1">{{ $systemName }}</h2>
            @if($address) <p class="mb-0 small">{{ $address }}</p> @endif
            @if($phone || $email) 
                <p class="mb-0 small">
                    @if($phone) <i class="fas fa-phone me-1"></i> {{ $phone }} @endif
                    @if($email) <span class="ms-2"><i class="fas fa-envelope me-1"></i> {{ $email }}</span> @endif
                </p>
            @endif
        </div>
    </div>
    <div class="text-center mt-3">
        <h4 class="text-uppercase fw-bold border-top border-bottom py-2 bg-light">@yield('report_title')</h4>
        <p class="mb-0 small">@yield('report_subtitle')</p>
    </div>
</div>

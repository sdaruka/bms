<nav :class="{ 'active': sidebarOpen }"
     class="sidebar p-3 d-flex flex-column justify-content-between" id="sidebar">
    <div class="side-nav">
        @php
            $showAiMenus = false; // Temporarily hide AI navigation for all roles.
            $activeCompany = auth()->user()->company;
            $systemLogo = ($activeCompany && $activeCompany->logo) ? asset($activeCompany->logo) : asset('images/logo.png');
        @endphp
        <!-- <div class="text-center mb-2 align-items-center justify-content-center d-flex">
            <img src="{{ $systemLogo }}" alt="Logo" class="img-fluid" style="max-width: 5vh;">
        </div> -->

<!--        @php-->
<!--    $user = Auth::user();-->
<!--    $profilePath = asset($user->profile_picture);-->
<!--    $imagePath = !empty($user->profile_picture) && file_exists($profilePath)-->
<!--        ? asset($user->profile_picture)-->
<!--        : asset('images/default-user.svg');-->
<!--@endphp-->
@php
$user = Auth::user();
@endphp
        
        <div class="d-flex flex-column align-items-center mb-2 profile-section px-2">
        @php
                $userCompanies = auth()->user()->companies;
                if (auth()->user()->is_super_admin) {
                    $userCompanies = \App\Models\Company::all();
                }
            @endphp
 
            @if ($userCompanies->count() > 1)
                <div class="mb-2 w-100">
                    {{-- Switch Company dropdown --}}
                    <form action="" method="POST" id="company-switch-form">
                        @csrf
                        <select class="form-select form-select-sm bg-warning text-white border-secondary mx-2 w-auto" 
                                onchange="this.form.action='/company/switch/' + this.value; this.form.submit()">
                            @foreach ($userCompanies as $comp)
                                <option value="{{ $comp->id }}" {{ auth()->user()->company_id == $comp->id ? 'selected' : '' }}>
                                    {{ $comp->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @endif    
        <a href="{{ route('profile.show', ['user' => $user->id]) }}"
                class="d-flex align-items-center text-white gap-2 py-2 text-decoration-none" data-bs-toggle="tooltip"
                data-bs-placement="top" title="Update profile">

                <img src="{{ $user->profile_picture ? asset( $user->profile_picture) : asset('images/default-user.svg') }}" class="rounded-circle shadow-lg" style="width: 40px; border: 1px solid #d5d6d3;"
                    alt="Profile Picture">

                <div class="d-flex flex-column">
                    <span class="text-white fw-semibold small">{{ $user->name }}</span>
                </div>

                <i class="fa-solid fa-square-pen ms-1" style="font-size: 0.9rem;"></i>
            </a>
            
        </div>

        @php
            $current = Request::segment(1);
        @endphp
        <ul class="nav flex-column">
            @if (auth()->user()->is_super_admin)
                <li class="nav-item">
                    <a href="{{ route('super_admin.index') }}"
                        class="nav-link {{ request()->routeIs('super_admin.index') ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-gauge-high me-2"></i> Dashboard
                    </a>
                </li>
                
            @endif
            @if (!auth()->user()->is_super_admin)
                <li class="nav-item">
                    <a href="{{ url('/dashboard') }}"
                        class="nav-link {{ $current === 'dashboard' ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-gauge me-2"></i> Dashboard
                    </a>
                </li>
            @endif
            @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff' || auth()->user()->is_super_admin)
                <li class="nav-item">
                    <a href="{{ url('/users') }}"
                        class="nav-link {{ $current === 'users' ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-user-group me-2"></i> Users
                    </a>
                </li>
            @endif

            
            @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                <li class="nav-item">
                    <a href="{{ url('/products') }}"
                        class="nav-link  {{ $current === 'products' ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-shirt me-2"></i> Products
                    </a>
                </li>
                <li class="nav-item">
                <a href="{{ url('/measurements') }}"
                    class="nav-link {{ $current === 'measurements' ? 'active fw-bold text-warning' : 'text-white' }}">
                    <i class="fa-solid fa-ruler-combined me-2"></i> Measurements
                </a>
            </li>
            @endif

            @if ($showAiMenus)
            @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff' || auth()->user()->is_super_admin)
            <li class="nav-item">
                <a href="{{ url('/ai-ml') }}"
                    class="nav-link {{ $current === 'ai-ml' || request()->routeIs('ai_ml.*') ? 'active fw-bold text-warning' : 'text-white' }}">
                    <i class="fa-solid fa-robot me-2"></i> AI / ML Integration
                </a>
            </li>
            @endif

            @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff' || auth()->user()->role == 'customer' || auth()->user()->is_super_admin)
            <li class="nav-item">
                <a href="{{ url('/ai-measurement') }}"
                    class="nav-link {{ $current === 'ai-measurement' || request()->routeIs('ai_measurement.*') ? 'active fw-bold text-warning' : 'text-white' }}">
                    <i class="fa-solid fa-ruler-combined me-2"></i> AI Measurements
                </a>
            </li>
            @endif
            @endif
            <li class="nav-item">
                <a href="{{ url('/orders') }}"
                    class="nav-link {{ $current === 'orders' ? 'active fw-bold text-warning' : 'text-white' }}">
                    <i class="fa-solid fa-boxes-stacked me-2"></i> Orders
                </a>
            </li>
            {{-- <li class="nav-item">
                <a href="{{ url('#') }}"
                    class="nav-link text-white {{ $current === 'jobs' ? 'active fw-bold' : '' }}">
                    <i class="fa-solid fa-briefcase me-2"></i> Jobs
                </a>
            </li> --}}
            @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
            <li class="nav-item">
                    <a class="nav-link {{request()->routeIs('customer_groups.*') ? 'active fw-bold text-warning' : 'text-white' }}"
                        href="{{ route('customer_groups.index') }}">
                        <i class="fa fa-users me-2"></i> {{-- Or a more fitting icon --}}
                        Customer Groups
                    </a>
                </li>    
            @endif

            {{-- Attendance: Admin sees all, Staff/Tailor/Artisan see their own --}}
                @if(auth()->user()->isAdmin() || auth()->user()->is_super_admin)
                    <li class="nav-item">
                        <a href="{{ route('attendance.index') }}"
                            class="nav-link {{ request()->routeIs('attendance.index') ? 'active fw-bold text-warning' : 'text-white' }}">
                            <i class="fa-solid fa-clock me-2"></i> Attendance
                        </a>
                    </li>
                <li class="nav-item">
                        <a href="{{ route('payroll.index') }}"
                            class="nav-link {{ request()->routeIs('payroll.*') ? 'active fw-bold text-warning' : 'text-white' }}">
                            <i class="fa-solid fa-money-check-dollar me-2"></i> Payroll
                        </a>
                    </li>
                    <li class="nav-item" x-data="{ open: {{ request()->routeIs('financial.*') ? 'true' : 'false' }} }">
                <a href="javascript:void(0)" @click="open = !open"
                    class="nav-link {{request()->routeIs('financial.*') ? 'active fw-bold text-warning' : 'text-white'}} d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-vault me-2"></i> Financials</span>
                    <i class="fa-solid" :class="open ? 'fa-chevron-down' : 'fa-chevron-right'" style="font-size: 0.7rem;"></i>
                </a>
                <ul class="nav flex-column ms-3" x-show="open" x-transition>
                    <li class="nav-item">
                        <a href="{{ route('financial.index') }}" class="nav-link small {{ request()->routeIs('financial.index') ? 'text-warning fw-bold' : 'text-white' }}">
                            <i class="fa-solid fa-chart-pie me-2"></i> Overview
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('financial.transactions') }}" class="nav-link small {{ request()->routeIs('financial.transactions') ? 'text-warning fw-bold' : 'text-white' }}">
                            <i class="fa-solid fa-exchange-alt me-2"></i> Transactions
                        </a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a href="{{ route('reports.index') }}"
                    class="nav-link {{request()->routeIs('reports.*') ? 'active fw-bold text-warning' : 'text-white'}}">
                    <i class="fa-solid fa-chart-line me-2"></i> Reports
                </a>
            </li>
                    @elseif(in_array(auth()->user()->role, ['staff', 'tailor', 'artisan']))
                    <li class="nav-item">
                        <a href="{{ route('attendance.self') }}"
                            class="nav-link {{ request()->routeIs('attendance.self') || request()->routeIs('attendance.self.store') ? 'active fw-bold text-warning' : 'text-white' }}">
                            <i class="fa-solid fa-clock me-2"></i> My Attendance
                        </a>
                    </li>
                    
                    {{-- <li class="nav-item">
                <a href="{{ route('accounts.index') }}"
                    class="nav-link {{request()->routeIs('accounts.*') ? 'active fw-bold text-warning' : 'text-white'}}">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i> Accounts
                </a>
            </li> --}}
            
            @endif

            @if (auth()->user()->role == 'admin')
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('subscription.*') ? 'active fw-bold text-warning' : 'text-white' }}" href="{{ route('subscription.dashboard') }}">
                        <i class="fa-solid fa-credit-card me-2"></i>
                        Subscription
                    </a>
                </li>
            @endif

            @if (auth()->user()->role == 'admin')
                <li class="nav-item">
                    <a href="{{ route('company.edit') }}"
                        class="nav-link {{ request()->routeIs('company.edit') ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-building me-2"></i> Company Settings
                    </a>
                </li>
            @endif
            @if (auth()->user()->is_super_admin)
                <li class="nav-item">
                    <a href="{{ route('super_admin.settings.payment') }}"
                        class="nav-link {{ request()->routeIs('super_admin.settings.*') || request()->routeIs('super_admin.plans.*') || request()->routeIs('super_admin.companies.*') || request()->routeIs('super_admin.ai_providers.*') ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-sliders me-2"></i> Super Admin
                    </a>
                </li>
                @if ($showAiMenus)
                <li class="nav-item">
                    <a href="{{ route('super_admin.ai_providers.index') }}"
                        class="nav-link {{ request()->routeIs('super_admin.ai_providers.*') ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-robot me-2"></i> AI Providers
                    </a>
                </li>
                @endif
                <li class="nav-item">
                    <a href="{{ route('super_admin.logs') }}"
                        class="nav-link {{ request()->routeIs('super_admin.logs') ? 'active fw-bold text-warning' : 'text-white' }}">
                        <i class="fa-solid fa-circle-info me-2"></i> System Logs
                    </a>
                </li>
            @endif
            
        </ul>
    </div>
    <style>
        .sidebar .nav-link {
            padding: 0.25rem 0.25rem;
            margin-bottom: 0.25rem;
            border-radius: 0.5rem;
            white-space: normal;
            font-size: .8vw;
        }
        .sidebar .nav-link i {
            /* min-width: 1.5vw; */
        }
    </style>
    <div style="position: sticky; bottom: 1rem; left: 1rem; right: 1rem;">
        <form id="logout-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" id="logout-link" class="btn btn-outline-warning w-100 shadow-sm">
                Logout
            </button>
        </form>
    </div>


</nav>
<script>
document.getElementById('logout-link').addEventListener('click', function (e) {
    e.preventDefault();

    if (navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ action: 'clearCache' });
    }

    // Delay briefly to ensure SW receives message
    setTimeout(function () {
        document.getElementById('logout-form').submit();
    }, 300);
});
</script>

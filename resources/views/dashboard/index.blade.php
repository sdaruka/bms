@extends('layouts.main')
@section('title', 'Dashboard')
@section('dashboard', 'active')

@section('content')
    <div class="row">
        <div class="col-12 mb-3">
            <h2 class="fw-bold text-dark">
                Welcome, {{ Auth::user()->name }}
                <small class="text-muted">(
                    @switch(Auth::user()->role)
                        @case('admin')
                            Administrator
                        @break

                        @case('staff')
                            Staff
                        @break

                        @case('tailor')
                            Tailor
                        @break

                        @case('artisan')
                            Artisan
                        @break

                        @default
                            Customer
                    @endswitch
                    )</small>
            </h2>
            <p class="text-muted">
                @if (Auth::user()->role === 'admin')
                    Here's your business performance at a glance.
                @elseif(Auth::user()->role === 'staff')
                    Keep track of your tasks and advances here.
                @else
                    Track your orders and payments here.
                @endif
            </p>
        </div>
        
            {{-- 🟢 START: Add Customer Group Filter Buttons 🟢 --}}
        @if(in_array(Auth::user()->role, ['admin', 'staff']))
            <div class="col-12 mb-3">
                <div class="btn-group shadow-sm" role="group" aria-label="Customer Group Filter">
                    {{-- "All Groups" button --}}
                    <a href="{{ route('dashboard.index') }}" class="btn {{ !$selectedGroupId ? 'btn-dark' : 'btn-outline-dark' }} fw-bold">
                        All Groups
                    </a>
                    {{-- Loop through each group to create a filter button --}}
                    @foreach($customerGroups as $group)
                        <a href="{{ route('dashboard.index', ['customer_group_id' => $group->id]) }}" class="btn {{ $selectedGroupId == $group->id ? 'btn-dark' : 'btn-outline-dark' }} fw-bold">
                            {{ $group->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        {{-- 🟢 END: Add Customer Group Filter Buttons 🟢 --}}

        {{-- Metric Cards --}}
        <div class="row g-3">
            {{-- Active Orders --}}
            <div class="col-md-6 col-xl-3 ">
                <a href="{{ route('orders.index') }}" class="text-decoration-none">
                    <x-metric-card title="Active Orders" value="{{ $activeOrders }}"
                        note="+{{ $recentOrders->count() }} since last week" total="{{ $totalOrders }}" icon="fa-box"
                        class="bg-warning " />
                </a>
            </div>

            {{-- Pending Orders --}}
            <div class="col-md-6 col-xl-3">
                <x-metric-card title="Pending Orders" value="{{ $pendingOrders }}" note="Awaiting processing"
                    icon="fa-hourglass-half" class="bg-primary-subtle " />
            </div>
            @if ($user->role === 'customer')
                <div class="col-md-6 col-xl-3">
                    <x-metric-card title="Completed Orders" value="{{ $completedOrders }}" note="Delivered or fulfilled"
                        icon="fa-check-circle" class="bg-primary-subtle " />
                </div>
            @endif

            @if (in_array($user->role, ['tailor', 'artisan']))
                {{-- Tailor/Artisan Financial Metrics --}}
                <div class="col-md-6 col-xl-3">
                    <x-metric-card title="Total Received" value="₹ {{ number_format($staffTotalReceived, 2) }}"
                        note="Salary/Bonus Credited" icon="fa-money-bill-wave" class="bg-info-subtle " />
                </div>
                <div class="col-md-6 col-xl-3">
                    <x-metric-card title="Total Payments" value="₹ {{ number_format($staffTotalPayments, 2) }}"
                        note="Cash/Transfer Given" icon="fa-money-bill-wave" class="bg-danger-subtle " />
                </div>
                {{-- <div class="col-md-6 col-xl-3">
        <x-metric-card 
            title="Total Refunds" 
            value="₹ {{ number_format($totals['refunds'], 2) }}" 
            note="Returned to customers" 
            icon="fa-rotate-left" 
            class="bg-warning-subtle " />
    </div> --}}

                <div class="col-md-6 col-xl-3">
                    <a href="{{route('users.ledger', Auth::user()->id)}}">
                    <x-metric-card title="Final Due" 
                        value="₹ {{ number_format(abs($staffFinalDue), 2) }}"
                        note="{{ $staffFinalDue >= 0 ? 'Due Till Date' : 'Credit Till Date' }}"
                        icon="fa-indian-rupee-sign"
                        class="{{ $staffFinalDue >= 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}" />
                </a>
                </div>
            @else
                {{-- Admin/Staff/Customer Metrics --}}
                <div class="col-md-6 col-xl-3">
                    <x-metric-card title="Total Order" value="₹ {{ number_format($totalOrdersAmount, 2) }}"
                        note="Credits from payments" icon="fa-receipt" class="bg-success-subtle " 
                        wholesale="₹ {{ number_format($totalWholesaleAmount, 2) }}" icon="fa-box"
                        regular="₹ {{ number_format($totalRegularAmount, 2) }}" icon="fa-shirt"
                        />
                </div>

                <div class="col-md-6 col-xl-3">
                    <x-metric-card title="Total Received" value="₹ {{ number_format($totals['received'], 2) }}"
                        note="Payments received" icon="fa-money-bill-wave" class="bg-info-subtle " />
                </div>

                <div class="col-md-6 col-xl-3">
                    <x-metric-card title="Pending Dues" value="₹ {{ number_format($totalDues, 2) }}"
                        note="{{ $totalDues > 0 ? 'Customer owes you' : 'You owe customer' }}" icon="fa-indian-rupee-sign"
                        class="bg-danger-subtle " />
                </div>
            @endif

            {{-- Refunds & Design Charge (optional) --}}
            {{-- 
        <div class="col-md-6 col-xl-3">
            <x-metric-card 
                title="Total Refunds" 
                value="₹ {{ number_format($totals['refunds'], 2) }}" 
                note="Returned to customers" 
                icon="fa-rotate-left" />
        </div>
        <div class="col-md-6 col-xl-3">
            <x-metric-card 
                title="Design Charges" 
                value="₹ {{ number_format($totals['design_charge'], 2) }}" 
                note="Extra charges added" 
                icon="fa-pencil-ruler" />
        </div>
        --}}
        </div>

        {{-- Recent Orders --}}
        <div class="card mt-4 shadow-sm border-0">
            <div class="card-header bg-dark text-white fw-bold fs-5 border-bottom">
                <i class="fa-solid fa-clock me-2"></i> Recent Orders
            </div>
            <div class="card-body">
                @if ($recentOrders->count())
                    <ul class="list-group list-group-flush">
                        @foreach ($recentOrders as $order)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <a href="{{ route('orders.show', $order->id) }}"
                                        class="text-decoration-none text-dark hover-link">
                                        <span class="fw-semibold">#{{ $order->id }}</span>
                                        <span class="text-muted">by {{ $order->user->name ?? 'Unknown' }}</span>
                                    </a>
                                    <br>
                                    <small class="text-muted">Placed on
                                        {{ \Carbon\Carbon::parse($order->order_date)->format('d M Y') }}</small>
                                </div>
                                @if($user->role === 'admin' || $user->role==='staff')
                                <div class="text-end">
                                    <span class="badge bg-primary-subtle text-primary fw-semibold">
                                        ₹{{ number_format($order->total_amount, 2) }}
                                    </span>
                                </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="text-center text-muted py-3">
                        <i class="fa-solid fa-inbox fs-4"></i>
                        <p class="mb-0">No recent orders found.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (navigator.onLine && typeof OfflineDB !== 'undefined') {
            // Trigger a background sync without blocking the UI
            OfflineDB.syncAllData().then(result => {
                if (result.success) {
                    // console.log('[Dashboard] Background sync successful');
                }
            }).catch(err => console.warn('[Dashboard] Background sync failed', err));
        }
    });
</script>
@endpush
@endsection

@php
    $user = auth()->user();
    $current = Request::segment(1);

    if ($user->is_super_admin) {
        $mobileNavItems = [
            ['label' => 'Home', 'icon' => 'fa-gauge-high', 'href' => route('super_admin.index'), 'active' => request()->routeIs('super_admin.index')],
            ['label' => 'Orders', 'icon' => 'fa-boxes-stacked', 'href' => route('orders.index'), 'active' => $current === 'orders'],
            ['label' => 'Users', 'icon' => 'fa-user-group', 'href' => route('users.index'), 'active' => $current === 'users'],
        ];
    } elseif ($user->role === 'admin' || $user->role === 'staff') {
        $mobileNavItems = [
            ['label' => 'Home', 'icon' => 'fa-gauge', 'href' => route('dashboard.index'), 'active' => $current === 'dashboard'],
            ['label' => 'Users', 'icon' => 'fa-user-group', 'href' => route('users.index'), 'active' => $current === 'users'],
        ];
    } else {
        $mobileNavItems = [
            ['label' => 'Home', 'icon' => 'fa-gauge', 'href' => route('dashboard.index'), 'active' => $current === 'dashboard'],
            ['label' => 'Orders', 'icon' => 'fa-boxes-stacked', 'href' => route('orders.index'), 'active' => $current === 'orders' && !request()->routeIs('orders.customer.create')],
            ['label' => 'Orders', 'icon' => 'fa-circle-plus', 'href' => route('orders.customer.create'), 'active' => request()->routeIs('orders.customer.create')],
            ['label' => 'Alerts', 'icon' => 'fa-bell', 'href' => route('notifications'), 'active' => $current === 'notifications'],
        ];
    }

    $showTransactionMenu = $user->is_super_admin || $user->role === 'admin' || $user->role === 'staff';
    $homeHref = $user->is_super_admin ? route('super_admin.index') : route('dashboard.index');
    $homeActive = $user->is_super_admin ? request()->routeIs('super_admin.index') : $current === 'dashboard';
    $ordersHref = $user->is_super_admin ? route('orders.index') : route('orders.create');
    $ordersActive = $user->is_super_admin ? $current === 'orders' : request()->routeIs('orders.create');
@endphp

<nav class="mobile-bottom-nav" aria-label="Mobile primary navigation">
    @if ($showTransactionMenu)
        <a href="{{ $homeHref }}"
           class="mobile-bottom-nav__item {{ $homeActive ? 'active' : '' }}"
           @if($homeActive) aria-current="page" @endif>
            <i class="fa-solid {{ $user->is_super_admin ? 'fa-gauge-high' : 'fa-gauge' }}" aria-hidden="true"></i>
            <span>Home</span>
        </a>

        <div class="mobile-bottom-nav__menu" x-data="{ transactionMenuOpen: false }" @click.outside="transactionMenuOpen = false">
            <button type="button"
                    class="mobile-bottom-nav__item mobile-bottom-nav__button {{ request()->routeIs('financial.receipts.create') || request()->routeIs('financial.payments.create') ? 'active' : '' }}"
                    @click="transactionMenuOpen = !transactionMenuOpen"
                    aria-haspopup="true"
                    :aria-expanded="transactionMenuOpen.toString()">
                <i class="fa-solid fa-right-left" aria-hidden="true"></i>
                <span>Transaction</span>
            </button>
            <div class="mobile-bottom-nav__context-menu" x-show="transactionMenuOpen" x-transition style="display: none;">
                <a href="{{ route('financial.receipts.create') }}" class="mobile-bottom-nav__context-item">
                    <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                    <span>Receipt</span>
                </a>
                <a href="{{ route('financial.payments.create') }}" class="mobile-bottom-nav__context-item">
                    <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                    <span>Payment</span>
                </a>
            </div>
        </div>

        <a href="{{ $ordersHref }}"
           class="mobile-bottom-nav__item mobile-bottom-nav__item--primary {{ $ordersActive ? 'active' : '' }}"
           @if($ordersActive) aria-current="page" @endif>
            <i class="fa-solid fa-circle-plus" aria-hidden="true"></i>
            <span>Orders</span>
        </a>

        <a href="{{ route('users.index') }}"
           class="mobile-bottom-nav__item {{ $current === 'users' ? 'active' : '' }}"
           @if($current === 'users') aria-current="page" @endif>
            <i class="fa-solid fa-user-group" aria-hidden="true"></i>
            <span>Users</span>
        </a>
    @else
        @foreach ($mobileNavItems as $item)
            <a href="{{ $item['href'] }}"
               class="mobile-bottom-nav__item {{ $item['active'] ? 'active' : '' }}"
               @if($item['active']) aria-current="page" @endif>
                <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    @endif

    <button type="button" class="mobile-bottom-nav__item mobile-bottom-nav__button" @click="toggle()" aria-label="Open full menu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
        <span>More</span>
    </button>
</nav>

@extends('layouts.main')
@section('dashboard', 'active')

@section('content')
    <div class="row">
        {{-- Welcome Section --}}
        <div class="col-12 mb-3">
            <h2 class="fw-bold">
                
                Welcome, {{ Auth::user()->name }}
                @if (Auth::user()->role === 'admin')
                    <small class="text-muted">(Administrator)</small>
                @elseif(Auth::user()->role === 'staff')
                    <small class="text-muted">(Staff)</small>
                @else
                    <small class="text-muted">(Customer)</small>
                @endif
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

        {{-- Metrics Row --}}
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('orders.index') }}">
                <x-metric-card icon="fas fa-shopping-cart" color="primary" title="Active Orders" value="{{ $totalOrders }}"
                    note="+{{ $recentOrders->count() }} since last week" />
            </a>
        </div>

        <div class="col-md-6 col-xl-3">
            <x-metric-card icon="fas fa-ruler" color="warning" title="Pending Fittings" value="{{ $pendingFittings ?? 0 }}"
                note="Due this week" />
        </div>

        <div class="col-md-6 col-xl-3">
            <a href="{{ route('accounts.index') }}">
            <x-metric-card icon="fas fa-wallet" color="danger" title="Pending Dues"
                value="₹ {{ number_format($totals['final_due'] ?? 0, 2) }}" note="Includes advances & refunds" />
            </a>
            </div>

        <div class="col-md-6 col-xl-3">
            <a href="{{ route('accounts.index') }}">
            <x-metric-card icon="fas fa-chart-line" color="success" title="Monthly Revenue"
                value="₹ {{ number_format($orders->sum('total_amount'), 2) }}" note="+15% from last month" />
            </a>
            </div>
    </div>

    {{-- Recent Orders Table --}}
    <div class="card mt-4">
        <div class="card-header fw-bold">
            Recent Orders
            <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-warning float-end">View All</a>
        </div>
        <div class="card-body p-0">
            @if ($recentOrders->count())
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr>
                                    <td>#{{ $order->id }}</td>
                                    <td>{{ $order->user->name ?? 'N/A' }}</td>
                                    <td>{{ $order->created_at->format('d M Y') }}</td>
                                    <td>
                                        <span class="badge bg-{{ $order->status == 'completed' ? 'success' : 'warning' }}">
                                            {{ ucfirst($order->status) }}
                                        </span>
                                    </td>
                                    <td>₹ {{ number_format($order->total_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="p-3 text-muted">No recent orders available.</p>
            @endif
        </div>
    </div>
@endsection

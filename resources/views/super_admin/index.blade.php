@extends('layouts.main')
@section('title', 'Super Admin Dashboard')

@section('content')
<style>
    .metric-card {
        border-left: 4px solid;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .metric-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.1) !important;
    }
    .metric-icon {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.5rem;
    }
    .section-header {
        border-left: 5px solid;
        padding-left: 15px;
        margin-bottom: 20px;
    }
    .stat-badge {
        font-size: 0.75rem;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
    }
</style>

<div class="container-fluid py-4">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Super Admin Dashboard</h2>
            <p class="text-muted mb-0">Comprehensive platform analytics and performance metrics</p>
        </div>
        <form action="{{ route('super_admin.index') }}" method="GET" class="d-flex gap-2">
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm" style="width: 150px;">
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm" style="width: 150px;">
            <button type="submit" class="btn btn-primary btn-sm px-4">
                <i class="fas fa-filter me-1"></i> Filter
            </button>
        </form>
    </div>

    @if(Session::has('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ Session::get('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Platform Health (SaaS) --}}
    <h5 class="section-header border-warning text-dark fw-bold">Platform Health (SaaS)</h5>
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #28a745 !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1 small text-uppercase fw-semibold">Total SaaS Revenue</p>
                            <h3 class="fw-bold mb-0 text-success">₹{{ number_format($totalRevenue, 2) }}</h3>
                            <small class="text-muted">All-time earnings</small>
                        </div>
                        <div class="metric-icon bg-success bg-opacity-10">
                            <i class="fas fa-rupee-sign text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #007bff !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1 small text-uppercase fw-semibold">Monthly Recurring Revenue</p>
                            <h3 class="fw-bold mb-0 text-primary">₹{{ number_format($mrr, 2) }}</h3>
                            <small class="text-muted">Active subscriptions</small>
                        </div>
                        <div class="metric-icon bg-primary bg-opacity-10">
                            <i class="fas fa-chart-line text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #17a2b8 !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1 small text-uppercase fw-semibold">Active Subscriptions</p>
                            <h3 class="fw-bold mb-0 text-info">{{ $activeSubscriptions }}</h3>
                            <small class="text-muted">Currently active</small>
                        </div>
                        <div class="metric-icon bg-info bg-opacity-10">
                            <i class="fas fa-users text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #ffc107 !important;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1 small text-uppercase fw-semibold">Total Companies</p>
                            <h3 class="fw-bold mb-0 text-warning">{{ $totalCompanies }}</h3>
                            <small class="text-muted">Registered tenants</small>
                        </div>
                        <div class="metric-icon bg-warning bg-opacity-10">
                            <i class="fas fa-building text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tenant Performance (BI) --}}
    <h5 class="section-header border-primary text-dark fw-bold">Tenant Performance (BI)</h5>
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #28a745 !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Net Sales Revenue</p>
                    <h3 class="fw-bold mb-0 text-success">₹{{ number_format($netSales, 2) }}</h3>
                    <small class="text-muted">Gross - Discounts</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #dc3545 !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Total Expenses</p>
                    <h3 class="fw-bold mb-0 text-danger">₹{{ number_format($totalExpenses, 2) }}</h3>
                    <small class="text-muted">Operating costs</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: {{ $netProfit >= 0 ? '#28a745' : '#dc3545' }} !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Net Profit</p>
                    <h3 class="fw-bold mb-0 {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">
                        ₹{{ number_format($netProfit, 2) }}
                    </h3>
                    <small class="text-muted">Sales - Expenses</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #6c757d !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Profit Margin</p>
                    <h3 class="fw-bold mb-0 text-secondary">
                        {{ $netSales > 0 ? number_format(($netProfit / $netSales) * 100, 1) : 0 }}%
                    </h3>
                    <small class="text-muted">Profitability ratio</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Revenue & Orders Overview --}}
    <h5 class="section-header border-success text-dark fw-bold">Revenue & Orders Overview</h5>
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #007bff !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Total Order Value</p>
                    <h3 class="fw-bold mb-0 text-primary">₹{{ number_format($totalOrderValue, 2) }}</h3>
                    <small class="text-muted">All orders</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #28a745 !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Revenue Received</p>
                    <h3 class="fw-bold mb-0 text-success">₹{{ number_format($receivedRevenue, 2) }}</h3>
                    <small class="text-muted">{{ $totalOrderValue > 0 ? number_format(($receivedRevenue / $totalOrderValue) * 100, 1) : 0 }}% collected</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #ffc107 !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Pending Revenue</p>
                    <h3 class="fw-bold mb-0 text-warning">₹{{ number_format($pendingRevenue, 2) }}</h3>
                    <small class="text-muted">Outstanding amount</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card metric-card border-0 shadow-sm h-100" style="border-left-color: #17a2b8 !important;">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase fw-semibold">Pending Orders</p>
                    <h3 class="fw-bold mb-0 text-info">{{ $pendingOrders }}</h3>
                    <small class="text-muted">{{ $completedOrders }} completed</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Section --}}
    <div class="row g-3 mb-4">
        {{-- Revenue Trends Chart --}}
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-chart-area me-2"></i>Revenue Trends (Last 6 Months)</h6>
                </div>
                <div class="card-body">
                    <canvas id="revenueTrendsChart" height="80"></canvas>
                </div>
            </div>
        </div>

        {{-- Revenue by Gateway --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-credit-card me-2"></i>Revenue by Gateway</h6>
                </div>
                <div class="card-body">
                    <canvas id="gatewayChart" height="160"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Products & Subscription Growth --}}
    <div class="row g-3 mb-4">
        {{-- Top Selling Products --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-star me-2"></i>Top Selling Products</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Product Name</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-end pe-3">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topProducts as $index => $product)
                                    <tr>
                                        <td class="ps-3">
                                            <span class="badge {{ $index < 3 ? 'bg-warning' : 'bg-light text-dark' }}">{{ $index + 1 }}</span>
                                        </td>
                                        <td class="fw-semibold">{{ $product->name }}</td>
                                        <td class="text-center">{{ $product->total_quantity }}</td>
                                        <td class="text-end pe-3 fw-bold text-success">₹{{ number_format($product->total_revenue, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">No product data available</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Subscription Growth --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-chart-line me-2"></i>Subscription Growth (Last 6 Months)</h6>
                </div>
                <div class="card-body">
                    <canvas id="subscriptionGrowthChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Company Performance & Top Companies --}}
    <div class="row g-3 mb-4">
        {{-- Top Performing Companies --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-trophy me-2"></i>Top Performing Companies</h6>
                </div>
                <div class="card-body">
                    <canvas id="topCompaniesChart" height="120"></canvas>
                </div>
            </div>
        </div>

        {{-- Order Status Breakdown --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);">
                    <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-tasks me-2"></i>Order Status Breakdown</h6>
                </div>
                <div class="card-body">
                    <canvas id="orderStatusChart" height="120"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Company Performance Table --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-building me-2"></i>Company-wise Performance Breakdown</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Company Name</th>
                                    <th class="text-center">Total Orders</th>
                                    <th class="text-end">Total Revenue</th>
                                    <th class="text-end">Received</th>
                                    <th class="text-end">Pending Amount</th>
                                    <th class="text-center pe-3">Pending Orders</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($companyPerformance as $company)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $company->name }}</td>
                                        <td class="text-center">
                                            <span class="stat-badge bg-primary bg-opacity-10 text-primary">{{ $company->total_orders }}</span>
                                        </td>
                                        <td class="text-end fw-bold">₹{{ number_format($company->total_revenue, 2) }}</td>
                                        <td class="text-end text-success">₹{{ number_format($company->received_revenue, 2) }}</td>
                                        <td class="text-end text-warning">₹{{ number_format($company->total_revenue - $company->received_revenue, 2) }}</td>
                                        <td class="text-center pe-3">
                                            <span class="stat-badge bg-warning bg-opacity-10 text-warning">{{ $company->pending_orders }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">No company performance data available</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Payments --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>Recent Payments</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Company</th>
                                    <th>Amount</th>
                                    <th>Gateway</th>
                                    <th>Status</th>
                                    <th class="pe-3">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentPayments as $payment)
                                    <tr>
                                        <td class="ps-3">{{ $payment->company->name ?? 'N/A' }}</td>
                                        <td class="fw-bold text-success">₹{{ number_format($payment->amount, 2) }}</td>
                                        <td><span class="stat-badge bg-light text-dark border">{{ ucfirst($payment->gateway) }}</span></td>
                                        <td>
                                            <span class="stat-badge {{ $payment->status == 'success' ? 'bg-success text-white' : 'bg-warning text-dark' }}">
                                                {{ ucfirst($payment->status) }}
                                            </span>
                                        </td>
                                        <td class="pe-3">{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">No recent payments</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Chart.js Scripts --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // Revenue Trends Chart
    const revenueTrendsCtx = document.getElementById('revenueTrendsChart');
    if (revenueTrendsCtx) {
        new Chart(revenueTrendsCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($revenueTrends->pluck('month')) !!},
                datasets: [{
                    label: 'Revenue (₹)',
                    data: {!! json_encode($revenueTrends->pluck('revenue')) !!},
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // Revenue by Gateway Chart
    const gatewayCtx = document.getElementById('gatewayChart');
    if (gatewayCtx) {
        new Chart(gatewayCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($revenueByGateway->pluck('gateway')->map(fn($g) => ucfirst($g))) !!},
                datasets: [{
                    data: {!! json_encode($revenueByGateway->pluck('total')) !!},
                    backgroundColor: ['#3395ff', '#6739b7', '#00baf2', '#c19d53', '#28a745']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // Top Companies Chart
    const topCompaniesCtx = document.getElementById('topCompaniesChart');
    if (topCompaniesCtx) {
        new Chart(topCompaniesCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($topCompanies->pluck('name')) !!},
                datasets: [{
                    label: 'Revenue (₹)',
                    data: {!! json_encode($topCompanies->pluck('total_revenue')) !!},
                    backgroundColor: 'rgba(67, 233, 123, 0.8)',
                    borderColor: '#43e97b',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // Subscription Growth Chart
    const subscriptionGrowthCtx = document.getElementById('subscriptionGrowthChart');
    if (subscriptionGrowthCtx) {
        new Chart(subscriptionGrowthCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($subscriptionGrowth->pluck('month')) !!},
                datasets: [{
                    label: 'New Subscriptions',
                    data: {!! json_encode($subscriptionGrowth->pluck('count')) !!},
                    borderColor: '#fa709a',
                    backgroundColor: 'rgba(250, 112, 154, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // Order Status Chart
    const orderStatusCtx = document.getElementById('orderStatusChart');
    if (orderStatusCtx) {
        new Chart(orderStatusCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($ordersByStatus->pluck('status')->map(fn($s) => ucfirst($s))) !!},
                datasets: [{
                    data: {!! json_encode($ordersByStatus->pluck('count')) !!},
                    backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#dc3545', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
</script>
@endsection

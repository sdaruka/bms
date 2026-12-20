@extends('layouts.main')
@section('title', 'Business Intelligence Dashboard')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Business Intelligence Dashboard</h2>
            <p class="text-muted">Global performance overview across all companies</p>
        </div>
        <form action="{{ route('super_admin.bi_dashboard') }}" method="GET" class="d-flex gap-2">
            <input type="date" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm">
            <input type="date" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    <!-- SaaS Metrics (Platform Health) -->
    <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-server me-2"></i>Platform Health (SaaS)</h5>
    <div class="row g-4 mb-5">
        <!-- Total Revenue -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase fw-bold text-success text-xs mb-1">Total SaaS Revenue</div>
                            <div class="h3 mb-0 fw-bold text-gray-800">₹{{ number_format($saasTotalRevenue, 2) }}</div>
                        </div>
                        <div class="fs-1 text-success opacity-25">
                            <i class="fa-solid fa-indian-rupee-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MRR -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase fw-bold text-primary text-xs mb-1">Monthly Recurring (MRR)</div>
                            <div class="h3 mb-0 fw-bold text-gray-800">₹{{ number_format($mrr, 2) }}</div>
                        </div>
                        <div class="fs-1 text-primary opacity-25">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Subscriptions -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-uppercase fw-bold text-info text-xs mb-1">Active Subscriptions</div>
                            <div class="h3 mb-0 fw-bold text-gray-800">{{ $activeSubscriptions }}</div>
                        </div>
                        <div class="fs-1 text-info opacity-25">
                            <i class="fa-solid fa-users-viewfinder"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="col-xl-3 col-md-6">
             <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-2">
                    <h6 class="m-0 font-weight-bold text-dark small">Recent Payments</h6>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush small">
                        @forelse($recentTransactions->take(3) as $txn)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-3 py-2">
                                <div>
                                    <div class="fw-bold">{{ $txn->company->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $txn->created_at->diffForHumans() }}</div>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success">₹{{ number_format($txn->amount) }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted">No payments yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <hr class="my-5">

    <!-- Business Intelligence (Tenant Performance) -->
    <h5 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-chart-pie me-2"></i>Tenant Performance (BI)</h5>
    
    <!-- Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: white;">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Total Companies</h6>
                    <h3 class="fw-bold mb-0">{{ $totalCompanies }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Net Sales Revenue</h6>
                    <h3 class="fw-bold mb-0">₹{{ number_format($netSales, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Total Expenses</h6>
                    <h3 class="fw-bold mb-0">₹{{ number_format($totalExpenses, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); color: white;">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Net Profit</h6>
                    <h3 class="fw-bold mb-0">₹{{ number_format($netProfit, 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Revenue Trend Chart -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light border-bottom py-3 d-flex align-items-center gap-2">
    <i class="fa-solid fa-circle-info text-info fs-4"></i>
    <h5 class="card-title text-info mb-0 fw-bold">Revenue Trends (Current Year)</h5>
</div>
                <div class="card-body">
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light border-bottom py-3 d-flex align-items-center gap-2">
                    <i class="fa-solid fa-stairs text-info fs-4"></i>
                    <h5 class="card-title text-info mb-0 fw-bold">Top Selling Products</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0">Product</th>
                                    <th class="border-0 text-end">Qty</th>
                                    <th class="border-0 text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topProducts as $item)
                                <tr>
                                    <td class="border-0 fw-medium">{{ optional($item->product)->name ?? 'N/A' }}</td>
                                    <td class="border-0 text-end">{{ $item->total_qty }}</td>
                                    <td class="border-0 text-end">₹{{ number_format($item->total_revenue, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Company Performance -->
        <div class="col-lg-12">
            <div class="card border-bottom bg-white shadow-sm">
                <div class="card-header bg-light border-0 py-3">
                    <h5 class="card-title text-info mb-0 fw-bold">Company Performance Breakdown</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0">Company Name</th>
                                    <th class="border-0 text-center">Total Orders</th>
                                    <th class="border-0 text-end">Total Revenue</th>
                                    <th class="border-0" style="width: 200px;">Market Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalGlobalRevenue = $companyPerformance->sum('revenue'); @endphp
                                @foreach($companyPerformance as $company)
                                <tr>
                                    <td class="border-0 fw-bold text-primary">{{ $company['name'] }}</td>
                                    <td class="border-0 text-center">{{ $company['orders_count'] }}</td>
                                    <td class="border-0 text-end fw-bold">₹{{ number_format($company['revenue'], 2) }}</td>
                                    <td class="border-0">
                                        @php $share = $totalGlobalRevenue > 0 ? ($company['revenue'] / $totalGlobalRevenue) * 100 : 0; @endphp
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $share }}%"></div>
                                        </div>
                                        <small class="text-muted">{{ number_format($share, 1) }}%</small>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const canvas = document.getElementById('revenueChart');
        if (!canvas) return;

        try {
            const ctx = canvas.getContext('2d');
            
            // Data from controller
            const labels = {!! json_encode($months) !!};
            const data = {!! json_encode($revenueValues) !!};

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue (₹)',
                        data: data,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#6366f1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Revenue: ₹' + context.parsed.y.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { borderDash: [5, 5] },
                            ticks: {
                                callback: function(value) { return '₹' + value.toLocaleString(); }
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        } catch (error) {
            console.error('Error initializing chart:', error);
        }
    });
</script>
@endpush

<style>
    .card { border-radius: 12px; }
    .table thead th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; }
    .progress { border-radius: 4px; background-color: #f3f4f6; }
</style>
@endsection

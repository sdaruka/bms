@extends('layouts.main')

@section('title', 'Reports Dashboard')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Business Reports</h2>
    </div>

    <div class="row g-4">
        {{-- Attendance Report Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-calendar-check fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Attendance Report</h5>
                    <p class="text-muted small mb-4">View a monthly grid of staff attendance with total present/absent counts.</p>
                    <a href="{{ route('reports.attendance') }}" class="btn btn-info w-100 text-white">View Report</a>
                </div>
            </div>
        </div>

        {{-- Outstanding Orders Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-boxes-stacked fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Outstanding Orders</h5>
                    <p class="text-muted small mb-4">Track all orders that are currently in progress or pending delivery.</p>
                    <a href="{{ route('reports.outstanding_orders') }}" class="btn btn-primary w-100">View Report</a>
                </div>
            </div>
        </div>

        {{-- Customer Balances Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-users-viewfinder fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Customer Balances</h5>
                    <p class="text-muted small mb-4">List all customers with outstanding payments and their total due.</p>
                    <a href="{{ route('reports.customer_balances') }}" class="btn btn-success w-100">View Report</a>
                </div>
            </div>
        </div>

        {{-- Customer Details Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-users fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Customer Details</h5>
                    <p class="text-muted small mb-4">View financial summary and ledger for all customers.</p>
                    <a href="{{ route('reports.customer_details') }}" class="btn btn-success w-100">View Report</a>
                </div>
            </div>
        </div>

        {{-- Staff Details Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-user-tie fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Staff Details</h5>
                    <p class="text-muted small mb-4">View financial summary and net balances for all staff members.</p>
                    <a href="{{ route('reports.staff_details') }}" class="btn btn-primary w-100">View Report</a>
                </div>
            </div>
        </div>

        {{-- Profit & Loss Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-file-invoice-dollar fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Profit & Loss (P&L)</h5>
                    <p class="text-muted small mb-4">Detailed statement of revenues, costs, and expenses incurred during a specific period.</p>
                    <a href="{{ route('reports.profit_loss') }}" class="btn btn-warning w-100">View Report</a>
                </div>
            </div>
        </div>

        {{-- Day Book Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-book fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Day Book</h5>
                    <p class="text-muted small mb-4">Chronological list of all transactions recorded on a specific date.</p>
                    <a href="{{ route('reports.day_book') }}" class="btn btn-info w-100 text-white">View Report</a>
                </div>
            </div>
        </div>

        {{-- Trial Balance Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-scale-balanced fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Trial Balance</h5>
                    <p class="text-muted small mb-4">Statement of all debits and credits in all accounts to verify accuracy.</p>
                    <a href="{{ route('reports.trial_balance') }}" class="btn btn-secondary w-100">View Report</a>
                </div>
            </div>
        </div>

        {{-- Balance Sheet Card --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center p-4">
                    <div class="bg-dark bg-opacity-10 text-dark rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-building-columns fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Balance Sheet</h5>
                    <p class="text-muted small mb-4">Financial statement that reports a company's assets, liabilities and equity.</p>
                    <a href="{{ route('reports.balance_sheet') }}" class="btn btn-dark w-100">View Report</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

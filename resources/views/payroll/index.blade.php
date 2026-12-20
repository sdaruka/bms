@extends('layouts.main')

@section('content')
<div class="container-fluid" x-data="payrollHandler()">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 mt-2">
         <h2 class="h4 mb-0">Payroll</h2>
         <form action="{{ route('payroll.index') }}" method="GET" x-ref="monthForm">
             <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}" @change="$refs.monthForm.submit()">
         </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="accordion" id="payrollAccordion">
        @forelse($staff as $user)
            @php
                $salary = $user->staffSalary->base_salary ?? 0;
                $payment = $user->salaryPayments->first(); // Filtered by month in controller
                $status = $payment ? $payment->status : 'unpaid';
            @endphp
            <div class="accordion-item">
                <h2 class="accordion-header" id="heading{{ $user->id }}">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $user->id }}" aria-expanded="false" aria-controls="collapse{{ $user->id }}">
                        <div class="d-flex w-100 justify-content-between align-items-center me-3">
                            <div>
                                <span class="fw-bold d-block">{{ $user->name }}</span>
                                <small class="text-muted">{{ ucfirst($user->role) }}</small>
                            </div>
                            <div class="text-end">
                                <span class="badge {{ $status == 'paid' ? 'bg-primary' : 'bg-secondary' }} mb-1">{{ $status == 'paid' ? 'Posted' : ucfirst($status) }}</span>
                                <span class="d-block small text-muted">{{ number_format($payment ? $payment->amount : $user->calculated_salary, 2) }}</span>
                            </div>
                        </div>
                    </button>
                </h2>
                <div id="collapse{{ $user->id }}" class="accordion-collapse collapse" aria-labelledby="heading{{ $user->id }}" data-bs-parent="#payrollAccordion">
                    <div class="accordion-body bg-light">
                        {{-- Base Salary Settings --}}
                        <div class="card mb-3 border-0 shadow-sm">
                            <div class="card-body p-3">
                                <h6 class="card-title small text-muted fw-bold">Salary Settings</h6>
                                <form action="{{ route('payroll.updateSalary') }}" method="POST" class="row g-2 align-items-end">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $user->id }}">
                                    <div class="col-5">
                                        <label class="small text-muted">Base Salary</label>
                                        <input type="number" step="0.01" name="base_salary" class="form-control form-control-sm" value="{{ $user->staffSalary->base_salary ?? '' }}" placeholder="0.00" required>
                                    </div>
                                    <div class="col-4">
                                        <label class="small text-muted">Type</label>
                                        <select name="type" class="form-select form-select-sm">
                                            <option value="monthly" {{ ($user->staffSalary->type ?? '') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                            <option value="daily" {{ ($user->staffSalary->type ?? '') == 'daily' ? 'selected' : '' }}>Daily</option>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <button type="submit" class="btn btn-sm btn-outline-primary w-100">Save</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        {{-- Payment Form --}}
                        @if(!$payment)
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-3">
                                <h6 class="card-title small text-muted fw-bold">Process Payment</h6>
                                <form action="{{ route('payroll.post') }}" method="POST" x-data="{ 
                                    base: {{ $user->calculated_salary ?? 0 }}, 
                                    deductions: 0, 
                                    bonuses: 0,
                                    get net() { return (parseFloat(this.base || 0) + parseFloat(this.bonuses || 0) - parseFloat(this.deductions || 0)).toFixed(2); }
                                }">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $user->id }}">
                                    <input type="hidden" name="month" value="{{ $month }}">
                                    
                                    @if($user->calculation_details)
                                        <div class="mb-3 p-2 bg-white rounded border small text-muted">
                                            <i class="fas fa-calculator me-1"></i> <strong>Calculation:</strong> {{ $user->calculation_details }}
                                        </div>
                                    @endif

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="small text-muted">Deductions</label>
                                            <input type="number" step="0.01" name="deductions" x-model="deductions" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-6">
                                            <label class="small text-muted">Bonuses</label>
                                            <input type="number" step="0.01" name="bonuses" x-model="bonuses" class="form-control form-control-sm">
                                        </div>
                                    </div>

                                    <div class="p-2 bg-white border rounded mb-3">
                                        <div class="d-flex justify-content-between fw-bold text-dark">
                                            <span>Net Pay:</span>
                                            <span x-text="net"></span>
                                            <input type="hidden" name="amount" :value="net">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="small text-muted">Expense Account (Debit)</label>
                                        <select name="expense_account_id" class="form-select form-select-sm" required>
                                            <option value="">-- Select Expense --</option>
                                            @foreach($expenseAccounts as $acc)
                                                <option value="{{ $acc->id }}" {{ \Illuminate\Support\Str::contains(strtolower($acc->name), 'salary') ? 'selected' : '' }}>{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="p-2 bg-light border rounded mb-3 small text-muted">
                                        <i class="fas fa-info-circle me-1"></i> This will record the salary in the staff ledger (Accounts Payable) to be paid later.
                                    </div>

                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-save me-2"></i> Post to Ledger
                                    </button>
                                </form>
                            </div>
                        </div>
                        @else
                        <div class="alert alert-success border-0 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-check-circle me-2"></i> <strong>Posted to Ledger</strong> on {{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}
                                    <a href="{{ route('payroll.payslip', $payment->id) }}" target="_blank" class="btn btn-sm btn-outline-success ms-3 px-3 shadow-none">
                                        <i class="fas fa-print me-1"></i> Print Payslip
                                    </a>
                                    <form action="{{ route('payroll.delete', $payment->id) }}" method="POST" class="d-inline ms-2" onsubmit="return confirm('Are you sure you want to revert this posted salary? This will delete the associated ledger and journal entries.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger px-3 shadow-none">
                                            <i class="fas fa-undo me-1"></i> Undo/Delete
                                        </button>
                                    </form>
                                </div>
                                <span class="fw-bold">{{ number_format($payment->amount, 2) }}</span>
                            </div>
                            <small class="text-muted d-block mt-1">Transaction Ref: #{{ $payment->transaction_id }}</small>
                            <small class="text-muted">Month: {{ $payment->month_year }}</small>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <p class="text-muted">No staff found.</p>
                <small>Ensure users have 'staff', 'tailor', or 'artisan' roles.</small>
            </div>
        @endforelse
    </div>
</div>
<script>
function payrollHandler() {
    return {}
}
</script>
@endsection

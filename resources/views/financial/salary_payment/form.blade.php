@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pay Salary</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">Staff Salary Payment</h1>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Payment Details</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('financial.salary_payment.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Select Staff Member</label>
                            <select name="staff_id" class="form-control select2" required>
                                <option value="">Select Staff</option>
                                @foreach($staff as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }} ({{ ucfirst($member->role) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Payment Date</label>
                                <input type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">₦</span>
                                    <input type="number" name="amount" class="form-control" step="0.01" placeholder="0.00" value="{{ old('amount') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Debit Account (Expense)</label>
                                <select name="salary_account_id" class="form-control" required>
                                    <option value="{{ $salaryAccount->id }}">{{ $salaryAccount->name }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Credit Account (Asset)</label>
                                <select name="cash_account_id" class="form-control" required>
                                    <option value="{{ $cashAccount->id }}">{{ $cashAccount->name }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Description (Optional)</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="e.g., Salary payment for December 2025"></textarea>
                        </div>

                        <div class="text-end">
                            <a href="{{ route('financial.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success px-4">Confirm Payment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

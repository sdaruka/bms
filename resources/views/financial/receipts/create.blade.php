@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('financial.transactions') }}">Transactions</a></li>
                    <li class="breadcrumb-item active" aria-current="page">New Receipt</li>
                </ol>
            </nav>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow mb-4 border-left-success">
        <div class="card-header py-3 d-flex justify-content-between align-items-center bg-success text-white">
            <h6 class="m-0 font-weight-bold">Accounting Voucher Creation: Receipt</h6>
            <div class="text-end">
                <span class="me-3">No. <span class="badge bg-white text-primary">{{ $nextReferenceNumber }}</span></span>
                <span>Date: <strong>{{ date('d-M-Y') }}</strong></span>
            </div>
        </div>
        <div class="card-body bg-light">
            <form action="{{ route('financial.receipts.store') }}" method="POST" id="receiptForm">
                @csrf
                
                <!-- Header Info -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Date</label>
                        <input type="date" name="date" class="form-control form-control-sm border-primary" value="{{ old('date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Account (Cash / Bank)</label>
                        <select name="primary_account_id" class="form-control form-control-sm select2 border-primary" required>
                            <option value="">Select Cash/Bank Account</option>
                            @foreach($cashBankAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }} (Bal: {{ number_format($account->balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Particulars Table -->
                <div class="table-responsive">
                    <table class="table table-bordered bg-white" id="itemsTable">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th width="60%">Particulars</th>
                                <th width="30%" class="text-end">Amount</th>
                                <th width="10%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="item-row">
                                <td>
                                    <select name="items[0][particular_id]" class="form-control form-control-sm select2" required>
                                        <option value="">Select Particulars</option>
                                        <optgroup label="Accounts">
                                            @foreach($accounts as $account)
                                                <option value="Account:{{ $account->id }}">{{ $account->code }} - {{ $account->name }} (Bal: {{ number_format($account->balance, 2) }})</option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Customers (Auto-Receivable)">
                                            @foreach($customers as $customer)
                                                <option value="Customer:{{ $customer->id }}">{{ $customer->name }} (Bal: {{ number_format($customer->balance, 2) }})</option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Staff (Auto-Payable)">
                                            @foreach($users as $user)
                                                <option value="User:{{ $user->id }}">{{ $user->name }} (Bal: {{ number_format($user->net_balance, 2) }})</option>
                                            @endforeach
                                        </optgroup>
                                    </select>
                                    <input type="text" name="items[0][description]" class="form-control form-control-sm mt-1 border-0 bg-light small" placeholder="Line narration (optional)">
                                </td>
                                <td class="align-middle">
                                    <input type="number" name="items[0][amount]" class="form-control form-control-sm text-end amount-input" step="0.01" value="0.00" required>
                                </td>
                                <td class="text-center align-middle"></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="text-end fw-bold">Total</td>
                                <td id="totalAmount" class="text-end fw-bold">0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="addRow">
                        <i class="fas fa-plus"></i> Add Row
                    </button>
                </div>

                <div class="mt-4">
                    <label class="form-label fw-bold">Narration:</label>
                    <textarea name="description" class="form-control form-control-sm border-primary" rows="2" placeholder="Enter voucher narration..."></textarea>
                </div>

                <div class="mt-4 text-end">
                    <a href="{{ route('financial.transactions') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-5" id="submitBtn" disabled>Accept</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('itemsTable').getElementsByTagName('tbody')[0];
    const addRowBtn = document.getElementById('addRow');
    const totalAmountEl = document.getElementById('totalAmount');
    const submitBtn = document.getElementById('submitBtn');
    let rowCount = 1;

    function calculateTotals() {
        let total = 0;
        document.querySelectorAll('.amount-input').forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        totalAmountEl.textContent = total.toFixed(2);
        submitBtn.disabled = total <= 0;
    }

    addRowBtn.addEventListener('click', function() {
        const newRow = table.insertRow();
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td>
                <select name="items[${rowCount}][particular_id]" class="form-control form-control-sm select2" required>
                    <option value="">Select Particulars</option>
                    <optgroup label="Accounts">
                        @foreach($accounts as $account)
                            <option value="Account:{{ $account->id }}">{{ $account->code }} - {{ $account->name }} (Bal: {{ number_format($account->balance, 2) }})</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Customers (Auto-Receivable)">
                        @foreach($customers as $customer)
                            <option value="Customer:{{ $customer->id }}">{{ $customer->name }} (Bal: {{ number_format($customer->balance, 2) }})</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Staff (Auto-Payable)">
                        @foreach($users as $user)
                            <option value="User:{{ $user->id }}">{{ $user->name }} (Bal: {{ number_format($user->net_balance, 2) }})</option>
                        @endforeach
                    </optgroup>
                </select>
                <input type="text" name="items[${rowCount}][description]" class="form-control form-control-sm mt-1 border-0 bg-light small" placeholder="Line narration (optional)">
            </td>
            <td class="align-middle">
                <input type="number" name="items[${rowCount}][amount]" class="form-control form-control-sm text-end amount-input" step="0.01" value="0.00" required>
            </td>
            <td class="text-center align-middle">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        `;
        rowCount++;
        attachListeners();
        // Re-initialize select2 for new elements if needed
        if (typeof $.fn.select2 !== 'undefined') {
            $(newRow).find('.select2').select2({
                theme: 'bootstrap-5'
            });
        }
    });

    function attachListeners() {
        document.querySelectorAll('.amount-input').forEach(input => {
            input.removeEventListener('input', calculateTotals);
            input.addEventListener('input', calculateTotals);
        });

        document.querySelectorAll('.remove-row').forEach(btn => {
            btn.addEventListener('click', function() {
                this.closest('tr').remove();
                calculateTotals();
            });
        });
    }

    attachListeners();
});
</script>

<style>
    .border-left-primary {
        border-left: 0.25rem solid var(--primary-gold) !important;
    }
    .form-control-sm {
        border-radius: 0;
    }
    .card-header {
        border-radius: 0 !important;
    }
</style>
@endsection

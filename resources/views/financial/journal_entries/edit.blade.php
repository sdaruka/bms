@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('financial.transactions') }}">Transactions</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit Journal Entry</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">Edit Journal Entry</h1>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-body">
            <form action="{{ route('financial.journal_entries.update', $entry) }}" method="POST" id="journalEntryForm">
                @csrf
                @method('PUT')
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="{{ old('date', $entry->date->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control" placeholder="e.g., Office Rent Payment" value="{{ old('description', $entry->description) }}" required>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered" id="itemsTable">
                        <thead class="thead-light">
                            <tr>
                                <th width="50%">Account</th>
                                <th width="20%">Debit</th>
                                <th width="20%">Credit</th>
                                <th width="10%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(old('items', $entry->items) as $index => $item)
                                <tr class="item-row">
                                    <td>
                                        <select name="items[{{ $index }}][account_id]" class="form-control select2" required>
                                            <option value="">Select Account</option>
                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}" {{ (isset($item['account_id']) ? $item['account_id'] : $item->account_id) == $account->id ? 'selected' : '' }}>
                                                    {{ $account->code }} - {{ $account->name }} (Bal: {{ number_format($account->balance, 2) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="items[{{ $index }}][debit]" class="form-control debit-input" step="0.01" value="{{ isset($item['debit']) ? $item['debit'] : $item->debit }}">
                                    </td>
                                    <td>
                                        <input type="number" name="items[{{ $index }}][credit]" class="form-control credit-input" step="0.01" value="{{ isset($item['credit']) ? $item['credit'] : $item->credit }}">
                                    </td>
                                    <td class="text-center">
                                        @if($index >= 2)
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-row">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td class="text-end font-weight-bold">Total</td>
                                <td id="totalDebit" class="text-end font-weight-bold">0.00</td>
                                <td id="totalCredit" class="text-end font-weight-bold">0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="addRow">
                        <i class="fas fa-plus"></i> Add Row
                    </button>
                </div>

                <div class="mt-4 text-end">
                    <a href="{{ route('financial.transactions') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4" id="submitBtn">Update Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('itemsTable').getElementsByTagName('tbody')[0];
    const addRowBtn = document.getElementById('addRow');
    const totalDebitEl = document.getElementById('totalDebit');
    const totalCreditEl = document.getElementById('totalCredit');
    const submitBtn = document.getElementById('submitBtn');
    let rowCount = {{ count(old('items', $entry->items)) }};

    function calculateTotals() {
        let totalDebit = 0;
        let totalCredit = 0;
        
        document.querySelectorAll('.debit-input').forEach(input => {
            totalDebit += parseFloat(input.value) || 0;
        });
        
        document.querySelectorAll('.credit-input').forEach(input => {
            totalCredit += parseFloat(input.value) || 0;
        });

        totalDebitEl.textContent = totalDebit.toFixed(2);
        totalCreditEl.textContent = totalCredit.toFixed(2);

        const balanced = Math.abs(totalDebit - totalCredit) < 0.01 && totalDebit > 0;
        submitBtn.disabled = !balanced;
        
        if (balanced) {
            totalDebitEl.classList.remove('text-danger');
            totalDebitEl.classList.add('text-success');
            totalCreditEl.classList.remove('text-danger');
            totalCreditEl.classList.add('text-success');
        } else {
            totalDebitEl.classList.add('text-danger');
            totalDebitEl.classList.remove('text-success');
            totalCreditEl.classList.add('text-danger');
            totalCreditEl.classList.remove('text-success');
        }
    }

    addRowBtn.addEventListener('click', function() {
        const newRow = table.insertRow();
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td>
                <select name="items[${rowCount}][account_id]" class="form-control select2" required>
                    <option value="">Select Account</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }} (Bal: {{ number_format($account->balance, 2) }})</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" name="items[${rowCount}][debit]" class="form-control debit-input" step="0.01" value="0.00"></td>
            <td><input type="number" name="items[${rowCount}][credit]" class="form-control credit-input" step="0.01" value="0.00"></td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        `;
        rowCount++;
        attachListeners();
    });

    function attachListeners() {
        document.querySelectorAll('.debit-input, .credit-input').forEach(input => {
            input.removeEventListener('input', calculateTotals);
            input.addEventListener('input', calculateTotals);
        });

        document.querySelectorAll('.remove-row').forEach(btn => {
            btn.addEventListener('click', function() {
                this.closest('tr').remove();
                calculateTotals();
            });
        });

        // Move focus to debit field after account selection
        $('.select2').on('select2:select', function(e) {
            const row = $(this).closest('tr');
            row.find('.debit-input').focus().select();
        });
    }

    attachListeners();
    calculateTotals(); // Initial calculation
});
</script>
@endsection

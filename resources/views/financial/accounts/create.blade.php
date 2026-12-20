@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item active" aria-current="page">New Account</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">Create New Account</h1>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Account Details</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('financial.accounts.store') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Account Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required placeholder="e.g., Office Rent">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Account Code</label>
                                <input type="text" name="code" class="form-control" placeholder="e.g., 5001">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Account Type <span class="text-danger">*</span></label>
                                <select name="type" id="accountType" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="asset">Asset</option>
                                    <option value="liability">Liability</option>
                                    <option value="equity">Equity</option>
                                    <option value="income">Income</option>
                                    <option value="expense">Expense</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Parent Account</label>
                                <select name="parent_id" id="parentAccount" class="form-select select2">
                                    <option value="">None (Primary Account)</option>
                                    @foreach($accounts as $parent)
                                        <option value="{{ $parent->id }}" data-type="{{ $parent->type }}">{{ $parent->code }} - {{ $parent->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_group" id="isGroup">
                                    <label class="form-check-label fw-bold" for="isGroup">
                                        Is Group?
                                    </label>
                                    <div class="form-text small">Check this if you want to create a category (e.g., Bank Accounts) instead of a direct ledger.</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Optional description..."></textarea>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="{{ route('financial.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Create Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const parentAccountSelect = document.getElementById('parentAccount');
    const accountTypeSelect = document.getElementById('accountType');
    
    // Auto-select account type based on parent account
    if (parentAccountSelect && accountTypeSelect) {
        parentAccountSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const parentType = selectedOption.getAttribute('data-type');
            
            if (parentType) {
                // Set the type to match parent's type
                accountTypeSelect.value = parentType;
            }
        });
    }
});
</script>
@endpush
@endsection

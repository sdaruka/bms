@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Edit Account</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">Edit Account: {{ $account->name }}</h1>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Account Details</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('financial.accounts.update', $account) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Account Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required value="{{ $account->name }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Account Code</label>
                                <input type="text" name="code" class="form-control" value="{{ $account->code }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Account Type <span class="text-danger">*</span></label>
                                <select name="type" class="form-select" required>
                                    <option value="asset" {{ $account->type == 'asset' ? 'selected' : '' }}>Asset</option>
                                    <option value="liability" {{ $account->type == 'liability' ? 'selected' : '' }}>Liability</option>
                                    <option value="equity" {{ $account->type == 'equity' ? 'selected' : '' }}>Equity</option>
                                    <option value="income" {{ $account->type == 'income' ? 'selected' : '' }}>Income</option>
                                    <option value="expense" {{ $account->type == 'expense' ? 'selected' : '' }}>Expense</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Parent Account</label>
                                <select name="parent_id" class="form-select select2">
                                    <option value="">None (Primary Account)</option>
                                    @foreach($accounts as $parent)
                                        <option value="{{ $parent->id }}" {{ $account->parent_id == $parent->id ? 'selected' : '' }}>{{ $parent->code }} - {{ $parent->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_group" id="isGroup" {{ $account->is_group ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="isGroup">
                                        Is Group?
                                    </label>
                                    <div class="form-text small">Check this if you want to create a category (e.g., Bank Accounts) instead of a direct ledger.</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">Description</label>
                                <textarea name="description" class="form-control" rows="3">{{ $account->description }}</textarea>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-between">
                            <a href="{{ route('financial.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0 text-gray-800">Financial Overview</h1>
            <div>
                <a href="{{ route('financial.accounts.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Account
                </a>
                <a href="{{ route('financial.transactions') }}" class="btn btn-primary">
                    <i class="fas fa-exchange-alt"></i> Transactions
                </a>
                <a href="{{ route('financial.salary_payment.form') }}" class="btn btn-primary">
                    <i class="fas fa-money-bill-wave"></i> Pay Salary
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Chart of Accounts</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th>
                            <th>Account Name</th>
                            <th>Type</th>
                            <th class="text-end">Balance</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($accounts as $account)
                            <tr>
                                <td><code>{{ $account->code }}</code></td>
                                <td><strong>{{ $account->name }}</strong></td>
                                <td>
                                    <span class="badge bg-{{ 
                                        $account->type == 'asset' ? 'info' : 
                                        ($account->type == 'liability' ? 'warning' : 
                                        ($account->type == 'income' ? 'success' : 
                                        ($account->type == 'expense' ? 'danger' : 'secondary'))) 
                                    }}">
                                        {{ ucfirst($account->type) }}
                                    </span>
                                </td>
                                <td class="text-end font-weight-bold">
                                    {{ number_format($account->balance, 2) }}
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="{{ route('financial.ledger', $account) }}" class="btn btn-sm btn-outline-primary" title="View Ledger">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <a href="{{ route('financial.accounts.edit', $account) }}" class="btn btn-sm btn-outline-secondary" title="Edit Account">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if(!$account->is_system)
                                            <form action="{{ route('financial.accounts.destroy', $account) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this account?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Account">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

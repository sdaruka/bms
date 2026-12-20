@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0 text-gray-800">Financial Transactions</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('financial.journal_entries.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Journal Entry
                </a>
                <a href="{{ route('financial.receipts.create') }}" class="btn btn-primary">
                    <i class="fas fa-file-invoice-dollar"></i> New Receipt
                </a>
                <a href="{{ route('financial.payments.create') }}" class="btn btn-primary">
                    <i class="fas fa-money-bill-wave"></i> New Payment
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

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <ul class="nav nav-tabs card-header-tabs" id="transactionTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === 'journal' ? 'active' : '' }}" href="{{ route('financial.transactions', ['tab' => 'journal']) }}">
                        <i class="fas fa-book me-1"></i> Journal Entries
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === 'receipt' ? 'active' : '' }}" href="{{ route('financial.transactions', ['tab' => 'receipt']) }}">
                        <i class="fas fa-file-invoice-dollar me-1"></i> Receipts
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === 'payment' ? 'active' : '' }}" href="{{ route('financial.transactions', ['tab' => 'payment']) }}">
                        <i class="fas fa-money-bill-wave me-1"></i> Payments
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="transactionTabsContent">
                <div class="table-responsive">
                    <table class="table table-hover" width="100%" cellspacing="0">
                        <thead class="thead-light">
                            <tr>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Accounts</th>
                                <th class="text-end">Amount</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($entries as $entry)
                                @php
                                    $type = 'Journal';
                                    $badgeClass = 'bg-primary';
                                    if (str_starts_with($entry->reference_number, 'RCT-')) {
                                        $type = 'Receipt';
                                        $badgeClass = 'bg-primary';
                                    } elseif (str_starts_with($entry->reference_number, 'PMT-')) {
                                        $type = 'Payment';
                                        $badgeClass = 'bg-primary';
                                    }
                                @endphp
                                <tr>
                                    <td><span class="badge {{ $badgeClass }}">{{ $type }}</span></td>
                                    <td>{{ \Carbon\Carbon::parse($entry->date)->format('d M Y') }}</td>
                                    <td>{{ $entry->description }}</td>
                                    <td>
                                        @foreach($entry->items as $item)
                                            <div class="small">
                                                {{ $item->account->name }} 
                                                @if($item->contactable)
                                                    @php
                                                        $ledgerUser = null;
                                                        if ($item->contactable_type === 'App\Models\User') {
                                                            $ledgerUser = $item->contactable;
                                                        } elseif ($item->contactable_type === 'App\Models\Customer') {
                                                            $ledgerUser = $item->contactable->user;
                                                        }
                                                    @endphp

                                                    @if($ledgerUser)
                                                        <a href="{{ route('users.ledger', $ledgerUser) }}" class="text-decoration-none">
                                                            <span class="badge bg-light text-dark border ms-1">
                                                                <i class="fas fa-user-tag me-1"></i>{{ $item->contactable->name }}
                                                            </span>
                                                        </a>
                                                    @else
                                                        <span class="badge bg-light text-dark border ms-1">
                                                            <i class="fas fa-user-tag me-1"></i>{{ $item->contactable->name }}
                                                        </span>
                                                    @endif
                                                @endif
                                                <span class="text-muted">({{ $item->debit > 0 ? 'Dr' : 'Cr' }})</span>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="text-end font-weight-bold">
                                        {{ number_format($entry->items->sum('debit'), 2) }}
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            @php
                                                $editRoute = route('financial.journal_entries.edit', $entry);
                                                if (str_starts_with($entry->reference_number, 'RCT-')) {
                                                    $editRoute = route('financial.receipts.edit', $entry);
                                                } elseif (str_starts_with($entry->reference_number, 'PMT-')) {
                                                    $editRoute = route('financial.payments.edit', $entry);
                                                }
                                            @endphp
                                            <a href="{{ $editRoute }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('financial.journal_entries.destroy', $entry) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this entry?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No {{ $tab }} entries found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-3">
                        {{ $entries->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

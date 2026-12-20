@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('financial.index') }}">Financials</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Journal Entries</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 text-gray-800">Journal Entries</h1>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">All Entries</h6>
            <a href="{{ route('financial.journal_entries.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> New Entry
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Accounts Involved</th>
                            <th class="text-end">Amount</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr>
                                <td>{{ $entry->date->format('d/m/Y') }}</td>
                                <td>
                                    <strong>{{ $entry->description }}</strong>
                                    @if($entry->reference_number)
                                        <br><small class="text-muted">Ref: {{ $entry->reference_number }}</small>
                                    @endif
                                </td>
                                <td>
                                    <ul class="list-unstyled mb-0 small">
                                        @foreach($entry->items as $item)
                                            <li>
                                                {{ $item->account->name }} 
                                                ({{ $item->debit > 0 ? 'Dr' : 'Cr' }})
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="text-end font-weight-bold">
                                    {{ number_format($entry->items->sum('debit'), 2) }}
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <a href="{{ route('financial.journal_entries.edit', $entry) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('financial.journal_entries.destroy', $entry) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this entry? This will affect account balances.')" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $entries->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

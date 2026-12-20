@extends('layouts.main')

@section('content')
<div class="container">
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Customers with Outstanding Balances</h5>
            <a href="{{ route('accounts.index') }}" class="btn btn-sm btn-outline-light">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="card-body">

            <!-- 🔍 Search Form -->
            <form method="GET" action="{{ route('accounts.customerwithoutsanding') }}" class="mb-4">
                <div class="input-group">
                    <input type="text" name="search" value="{{ request('search') }}" 
                           class="form-control" placeholder="Search by name, email or phone...">
                    <button class="btn btn-outline-warning" type="submit">
                        <i class="fa fa-search"></i> Search
                    </button>
                </div>
            </form>

            <div class="row g-3">
                @forelse ($usersWithOutstandingBalance as $user)
                    <div class="col-12 col-md-6 col-lg-3">
                        <div class="card shadow-sm border-0 h-100 rounded-3 
                            @if($loop->even) bg-warning-subtle @else bg-info-subtle @endif 
                        transition-all"
                        style="transition: transform 0.2s ease, box-shadow 0.2s ease;"
                        onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 6px 16px rgba(0,0,0,0.15)'"
                        onmouseout="this.style.transform=''; this.style.boxShadow='';">
                            <div class="card-body">
                                <h6 class="fw-bold mb-1">{{ $user->name }}</h6>
                                <p class="mb-2">
                                    <span class="text-danger fw-bold">
                                        Rs. {{ number_format($user->outstanding_balance, 2) }}
                                    </span>
                                </p>
                                <a href="{{ route('users.ledger', $user->id) }}" 
                                   class="btn btn-sm btn-outline-info">
                                   <i class="fa fa-eye"></i> View Ledger
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-muted">
                        No customers with outstanding balances.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="mt-4">
            {{ $usersWithOutstandingBalance->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection

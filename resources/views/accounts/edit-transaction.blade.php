@extends('layouts.main')

@section('title', 'Edit Transaction')

@section('content')
    <div class="container mt-4">
        <div class="card shadow-sm border-0 mx-auto" style="max-width: 600px;">
            <div class="card-header bg-dark text-white text-center">
                <h5 class="mb-0">Edit Transaction</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('transactions.update', $transaction->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3 row g-3">
                        {{-- Date Input --}}
                        <div class="col-md-6">
                            <div class="input-group flex-grow-1">
                                <label for="date" class="input-group-text bg-dark text-white">Date</label>
                                <input type="text" name="date" id="date"
                                    class="form-control @error('date') is-invalid @enderror"
                                    value="{{ old('date', \Carbon\Carbon::parse($transaction->date ?? $transaction->created_at)->format('d-m-Y')) }}" 
                                    placeholder="dd-mm-yyyy" required>
                                @error('date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Type Selector --}}
                        <div class="col-md-6">
                            <div class="input-group flex-grow-1">
                                <label for="type" class="input-group-text bg-dark text-white">Dr/Cr</label>
                                <select name="type" id="type"
                                    class="form-select @error('type') is-invalid @enderror" required>
                                    <option value="">-- Select Type --</option>
                                    <option value="credit" {{ old('type', $transaction->type) == 'credit' ? 'selected' : '' }}>Payment In (Credit)</option>
                                    <option value="debit" {{ old('type', $transaction->type) == 'debit' ? 'selected' : '' }}>Payment Out (Debit)</option>
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Customer Selector --}}
                    <div class="mb-3">
                        <div class="input-group flex-grow-1">
                            <label for="customer_id" class="input-group-text bg-dark text-white">Related Customer</label>
                            <select name="customer_id" id="customer_id"
                                class="form-select @error('customer_id') is-invalid @enderror">
                                <option value="">-- Select a Customer --</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}"
                                        {{ old('customer_id', $transaction->customer_id) == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }} ({{ $customer->phone_number }}) (Bal: {{ number_format($customer->balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mt-2">
                            <span id="outStandingTillDate" class="badge rounded-pill px-3 py-2 fw-semibold d-none"></span>
                        </div>
                    </div>

                    {{-- Staff Selector --}}
                    <div class="mb-3">
                        <div class="input-group flex-grow-1">
                            <label for="user_id" class="input-group-text bg-dark text-white">Related Staff/Artisan</label>
                            <select name="user_id" id="user_id"
                                class="form-select @error('user_id') is-invalid @enderror">
                                <option value="">-- Select a Staff Member --</option>
                                @foreach ($staff as $user)
                                    <option value="{{ $user->id }}"
                                        {{ old('user_id', $transaction->user_id) == $user->id ? 'selected' : '' }}>
                                        {{ $user->name }} ({{ $user->phone }}) (Bal: {{ number_format($user->net_balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Amount Input --}}
                    <div class="mb-3">
                        <div class="input-group flex-grow-1">
                            <label for="amount" class="input-group-text bg-dark text-white gap-2">
                                Amount
                                <i class="fa-solid fa-indian-rupee-sign"></i>
                            </label>
                            <input type="number" name="amount" id="amount"
                                class="form-control @error('amount') is-invalid @enderror"
                                value="{{ old('amount', $transaction->amount) }}" required>
                            @error('amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Description --}}
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description</label>
                        <input type="text" name="description" id="description"
                            class="form-control @error('description') is-invalid @enderror"
                            value="{{ old('description', $transaction->description) }}">
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Buttons --}}
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-warning shadow-sm">Update Transaction</button>
                        <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Outstanding Balance Script --}}
    <script>
        document.getElementById('customer_id').addEventListener('change', function () {
            const customerId = this.value;
            const span = document.getElementById('outStandingTillDate');

            span.textContent = '';
            span.className = 'badge rounded-pill px-3 py-2 fw-semibold d-inline-block';

            if (!customerId) return;

            fetch(`${window.APP_URL}/accounts/outstanding/${customerId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.outstanding_balance !== undefined) {
                        const balance = parseFloat(data.outstanding_balance).toFixed(2);
                        span.textContent = `Outstanding: ₹ ${balance}`;

                        if (balance > 0) {
                            span.classList.add('bg-danger', 'text-white');
                        } else if (balance < 0) {
                            span.classList.add('bg-success', 'text-white');
                            span.textContent = `Advance: ₹ ${Math.abs(balance).toFixed(2)}`;
                        } else {
                            span.classList.add('bg-secondary', 'text-white');
                            span.textContent = 'Settled';
                        }
                    } else if (data.error) {
                        span.textContent = data.error;
                        span.classList.add('bg-warning', 'text-dark');
                    } else {
                        span.textContent = 'No data';
                        span.classList.add('bg-light', 'text-muted');
                    }
                })
                .catch(err => {
                    console.error('Error fetching outstanding:', err);
                    span.textContent = 'Error';
                    span.classList.add('bg-danger', 'text-white');
                });
        });
    </script>
@endsection
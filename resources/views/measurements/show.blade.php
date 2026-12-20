@extends('layouts.main')

@section('title', 'Order Details')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Order #{{ $order->id }}</h2>
            <p class="text-muted mb-0">Customer: {{ $order->customer->name }}</p>
        </div>
        <div class="d-flex gap-2">
            {{-- Button to edit the order --}}
            <a href="{{ route('orders.edit', $order->id) }}" class="btn btn-warning">
                <i class="fa-solid fa-edit me-1"></i> Edit Order
            </a>

            {{-- Button to print the order --}}
            <a href="{{ route('orders.print', $order->id) }}" class="btn btn-primary" target="_blank">
                <i class="fa-solid fa-print me-1"></i> Print
            </a>
            
            {{-- Button to update order status --}}
            @if ($order->status === 'pending')
                <form action="{{ route('orders.updateStatus', $order->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-check me-1"></i> Mark as Completed
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Order Status and Details Card --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title fw-semibold">Order Information</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Status:</strong>
                    @switch($order->status)
                        @case('pending')
                            <span class="badge bg-warning text-dark">{{ ucfirst($order->status) }}</span>
                            @break
                        @case('in_progress')
                            <span class="badge bg-primary">{{ ucfirst($order->status) }}</span>
                            @break
                        @case('completed')
                            <span class="badge bg-success">{{ ucfirst($order->status) }}</span>
                            @break
                        @default
                            <span class="badge bg-secondary">{{ ucfirst($order->status) }}</span>
                    @endswitch
                </div>
                <div class="col-md-6">
                    <strong>Due Date:</strong> {{ \Carbon\Carbon::parse($order->due_date)->format('M d, Y') }}
                </div>
                <div class="col-md-6">
                    <strong>Assigned Staff:</strong> {{ $order->assignedStaff->name ?? 'Not Assigned' }}
                </div>
                <div class="col-md-6">
                    <strong>Total Amount:</strong> ${{ number_format($order->total_amount, 2) }}
                </div>
            </div>
        </div>
    </div>

    {{-- Product and Measurements Card --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Products</div>
        <div class="card-body">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Measurements</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>
                                @foreach ($item->measurements as $key => $value)
                                    <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $value }}cm<br>
                                @endforeach
                            </td>
                            <td>{{ $item->notes ?? 'N/A' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Customer Communications Card --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Customer Communications</div>
        <div class="card-body">
            {{-- This is a placeholder for a list of communications/notes. --}}
            {{-- You would loop through a collection of communications here --}}
            {{-- For example: @foreach($order->communications as $comm) ... @endforeach --}}
            <p class="text-muted text-center">No communications for this order yet.</p>
            {{-- Add a form to add a new communication --}}
            <form action="{{ route('customers.communications.store', $order->customer->id) }}" method="POST">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <div class="input-group">
                    <textarea name="message" class="form-control" placeholder="Add a new note or message..."></textarea>
                    <button type="submit" class="btn btn-outline-secondary">Add Note</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

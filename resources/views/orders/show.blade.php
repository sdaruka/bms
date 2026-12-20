@extends('layouts.main')

@section('title', 'Order Details')

@section('content')
<div class="container" x-data="{ previewImage: null }" @keydown.escape.window="previewImage = null">

    <div class="row justify-content-between align-items-center mb-4">
        <div class="col-md-4">
            <h2>Order #{{ $order->order_number }}</h2>
        </div>
        <div class="col-md-8 text-end">
            @if (auth()->user()->role === 'admin' || auth()->user()->role === 'staff')
                @if ($order->status === 'Pending Approval')
                    <a href="javascript:void(0)" class="btn btn-success fw-semibold me-2"
                        onclick="openApproveRejectModal({{ json_encode($order->load('user', 'items.product')) }})">
                        <i class="fa fa-check"></i> Review & Approve
                    </a>
                @endif
                <a href="{{ route('orders.edit', $order) }}" class="btn btn-warning fw-semibold me-2">
                    <i class="fa fa-edit"></i> Edit Order
                </a>
            @endif
            <a href="{{ route('orders.index') }}" class="btn btn-info fw-semibold me-2">
                <i class="fa fa-arrow-left"></i> Back to Orders
            </a>
            <a href="{{ route('orders.print', $order) }}" class="btn btn-success fw-semibold">
                <i class="fas fa-print"></i> Print
            </a>
        </div>
    </div>

    {{-- Status Alert for Pending Approval / Rejected --}}
    @if ($order->status === 'Pending Approval')
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="fa-solid fa-clock fa-lg me-3"></i>
            <div>
                <strong>Awaiting Approval</strong> — This order was submitted by
                {{ $order->submittedByUser->name ?? 'a customer' }} and is waiting for admin review.
            </div>
        </div>
    @elseif ($order->status === 'Rejected')
        <div class="alert alert-danger d-flex align-items-start mb-4">
            <i class="fa-solid fa-ban fa-lg me-3 mt-1"></i>
            <div>
                <strong>Order Rejected</strong><br>
                <span>{{ $order->rejection_reason }}</span>
            </div>
        </div>
    @endif

    {{-- Success Message --}}
    @if (session('status'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fa fa-check-circle me-1"></i> {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <p><strong>Customer:</strong> {{ $order->user->name }}</p>
            <p><strong>Contact:</strong> {{ $order->user->phone }}</p>
            <p><strong>Delivery Date:</strong> {{ \Carbon\Carbon::parse($order->delivery_date)->format('d/m/Y') }}</p>
            <p><strong>Order Date:</strong> {{ \Carbon\Carbon::parse($order->order_date)->format('d/m/Y') }}</p>

            <p><strong>Status:</strong>
                <span class="badge
                    @if($order->status === 'Pending Approval') border border-warning text-warning
                    @elseif($order->status === 'Rejected') bg-danger
                    @elseif($order->status === 'Pending') bg-warning text-dark
                    @elseif($order->status === 'Delivered') bg-success
                    @elseif($order->status === 'Cancelled') bg-danger
                    @else bg-primary
                    @endif
                ">{{ $order->status }}</span>
            </p>

            @if (in_array(auth()->user()->role, ['admin', 'staff', 'customer']))
                <p><strong>Design Charge:</strong> ₹{{ number_format($order->design_charge, 2) }}</p>
                <p><strong>Discount:</strong> ₹{{ number_format($order->discount, 2) }}</p>
                <p><strong>Received:</strong> ₹{{ number_format($order->received, 2) }}</p>
                <p><strong>Total Amount:</strong> ₹{{ number_format($order->total_amount, 2) }}</p>
            @endif

            @if(!empty($order->remarks))
                <p><strong>Remarks:</strong> {{ $order->remarks }}</p>
            @endif

            @foreach($order->items as $item)
                @if(!empty($item->narration))
                    <p><strong>Item Remarks:</strong> {{ $item->narration }}</p>
                @endif
            @endforeach

            {{-- Approval Info --}}
            @if ($order->approved_by)
                <hr>
                <p class="text-success mb-1">
                    <i class="fa fa-check-circle me-1"></i>
                    <strong>Approved by:</strong> {{ $order->approvedByUser->name ?? 'Admin' }}
                    @if ($order->approved_at)
                        on {{ $order->approved_at->format('d/m/Y h:i A') }}
                    @endif
                </p>
            @endif

            @if ($order->submitted_by)
                <p class="text-muted mb-0">
                    <i class="fa fa-paper-plane me-1"></i>
                    <strong>Submitted by:</strong> {{ $order->submittedByUser->name ?? 'Customer' }}
                </p>
            @endif
        </div>
    </div>

    @foreach ($order->items as $item)
        <div class="card mb-3">
            <div class="card-header fw-semibold">
                {{ $item->product->name }} × {{ $item->quantity }}
            </div>
            <div class="card-body">
                @if (in_array(auth()->user()->role, ['admin', 'staff', 'customer']))
                    <p><strong>Rate:</strong> ₹{{ number_format($item->rate, 2) }}</p>
                    <p><strong>Amount:</strong> ₹{{ number_format($item->rate * $item->quantity, 2) }}</p>
                @endif

                @if ($item->designs->count())
                    <div class="mb-3">
                        <strong>Selected Designs:</strong>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($item->designs as $design)
                                <div class="design-thumb border rounded p-1 text-center" style="width: 120px;">
                                    <img src="{{ asset($design->design_image) }}"
                                         alt="{{ $design->design_title }}"
                                         class="img-fluid rounded shadow-sm cursor-pointer"
                                         style="height: 80px; object-fit: cover;"
                                         @click="previewImage = '{{ asset($design->design_image) }}'"
                                         title="Click to preview">
                                    <small class="d-block mt-1 text-muted">{{ $design->design_title }}</small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($item->custom_design_image)
                    <div class="mb-3">
                        <strong>Uploaded Custom Design:</strong><br>
                        <img src="{{ $item->design_image_url }}"
                             class="img-fluid rounded shadow-sm cursor-pointer"
                             style="max-height: 120px;"
                             @click="previewImage = '{{ $item->design_image_url }}'"
                             title="Click to preview">
                        <p><small>Title: {{ $item->custom_design_title ?? '—' }}</small></p>
                    </div>
                @endif

                <div>
                    <strong>Measurements:</strong>
                    <ul class="list-group list-group-flush">
                        @foreach (config('measurements') as $label)
                            @php
                                $matched = $item->measurements->firstWhere('name', $label);
                            @endphp
                            @if ($matched && $matched->pivot && $matched->pivot->value)
                                <li class="list-group-item">{{ $label }}: {{ $matched->pivot->value }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endforeach

    <template x-if="previewImage">
        <div class="position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 d-flex justify-content-center align-items-center"
             style="z-index: 1055;" @click="previewImage = null">
            <img :src="previewImage" class="img-fluid rounded shadow-lg preview-img" style="max-height: 90vh;">
        </div>
    </template>

    {{-- Approve/Reject Modal (for admin/staff viewing Pending Approval orders) --}}
    @if ((auth()->user()->role === 'admin' || auth()->user()->role === 'staff') && $order->status === 'Pending Approval')
        @include('orders.partial.approve-reject-modal')
    @endif
</div>

<style>
    .design-thumb img {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer;
    }

    .design-thumb img:hover {
        transform: scale(1.05);
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
    }

    .preview-img {
        animation: fadeIn 0.3s ease-in-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
</style>
@endsection

{{-- resources/views/orders/_order_cards.blade.php --}}

<div class="row g-3 orders-grid-content">
    @if ($orders->count())
        @foreach ($orders->sortBy('delivery_date') as $order)
            @php
                $isOverdue = \Carbon\Carbon::parse($order->delivery_date)->isPast() &&
                    $order->status !== 'Completed' && $order->status !== 'Delivered';

                $isPendingSoon = \Carbon\Carbon::parse($order->delivery_date)->isBetween(now(), now()->copy()->addDays(3)) &&
                    $order->status !== 'Completed';
            @endphp

            <div class="col-12 col-md-6 col-lg-4 card-order">
                <div class="card h-100 {{ $isOverdue ? 'border-danger shadow-sm' : ($isPendingSoon ? 'border-warning shadow-sm' : '') }}">
                    <div class="card-body d-flex flex-column">
                        <a href="{{ route('orders.show', $order) }}" class="order-card-link text-decoration-none flex-grow-1">
                            <h5 class="card-title d-flex justify-content-between align-items-center">
                                <span>Order #{{ $order->order_number ?? $loop->iteration + ($orders->currentPage() - 1) * $orders->perPage() }}</span>
                                <span x-data="{ status: '{{ $order->status }}' }">
                                    <span class="badge"
                                        :class="{
                                            'bg-primary': status === 'Assigned',
                                            'bg-info': status === 'Completed',
                                            'bg-warning text-dark': status === 'Pending',
                                            'bg-danger': status === 'Cancelled',
                                            'bg-dark': status === 'Alteration',
                                            'bg-success': status === 'Delivered',
                                            'bg-light text-info': status === 'In Progress',
                                            'bg-secondary': !['Assigned', 'Pending', 'Completed', 'Cancelled', 'Alteration', 'Delivered', 'In Progress'].includes(status)
                                        }"
                                        x-text="status"></span>
                                    @if ($order->status === 'Assigned' || ($order->status === 'Alteration' && $order->artisan))
                                        <p class="text-muted small d-block mt-1">
                                            {{ $order->artisan?->name ?? 'Unknown User' }}
                                        </p>
                                    @endif
                                </span>
                            </h5>
                            
                            <h6 class="card-subtitle mb-2">
                                Customer: {{ $order->user->name }}
                                @if ($order->user->role != 'admin' && $order->user->role != 'staff')
                                    | {{ $order->user->phone }}
                                @endif
                            </h6>

                            <p class="card-text mb-1">
                                <strong>Delivery Date:</strong>
                                {{ \Carbon\Carbon::parse($order->delivery_date)->format('d M Y') }}
                                @if ($isOverdue)
                                    <span class="badge bg-danger ms-2">Overdue</span>
                                @elseif ($isPendingSoon)
                                    <span class="badge bg-warning ms-2">Pending Soon</span>
                                @endif
                            </p>

                            @if (in_array(auth()->user()->role, ['admin', 'staff', 'customer']))
                                <p class="card-text mb-3"><strong>Total:</strong> ₹{{ number_format($order->total_amount, 2) }}</p>
                            @endif
                        </a>

                        <div class="order-card-actions mt-auto d-flex justify-content-between align-items-center">
                            {{-- ALPINE.JS STATUS DROPDOWN --}}
                            <div class="dropdown" x-data="{ open: false, status: '{{ $order->status }}' }" @click.outside="open = false" 
                                 :class="{ 'order-card-dropdown-open': open }">
                                @if (auth()->user()->role !== 'customer')
                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                    @click.stop="open = !open" aria-expanded="false">
                                    Update Status
                                </button>
                                @endif
                                <ul class="dropdown-menu" :class="{ 'show': open }">
                                    @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                                        @foreach (['Assigned', 'Pending', 'Completed', 'Cancelled', 'Alteration', 'Delivered', 'In Progress'] as $s)
                                            <li>
                                                <button type="button" class="dropdown-item"
                                                    @click.stop="
                                                        fetch('{{ route('orders.updateStatus', $order) }}', {
                                                            method: 'POST',
                                                            headers: {
                                                                'Content-Type': 'application/json',
                                                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                            },
                                                            body: JSON.stringify({ status: '{{ $s }}' })
                                                        }).then(res => res.ok && (status = '{{ $s }}'));
                                                        open = false;
                                                    ">
                                                    {{ $s }}
                                                </button>
                                            </li>
                                        @endforeach
                                    @elseif (auth()->user()->role == 'tailor' || auth()->user()->role == 'artisan')
                                        @foreach (['Assigned', 'Completed', 'In Progress'] as $s)
                                            <li>
                                                <button type="button" class="dropdown-item"
                                                    @click.stop="
                                                        fetch('{{ route('orders.updateStatus', $order) }}', {
                                                            method: 'POST',
                                                            headers: {
                                                                'Content-Type': 'application/json',
                                                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                                            },
                                                            body: JSON.stringify({ status: '{{ $s }}' })
                                                        }).then(res => res.ok && (status = '{{ $s }}'));
                                                        open = false;
                                                    ">
                                                    {{ $s }}
                                                </button>
                                            </li>
                                        @endforeach
                                    @endif
                                </ul>
                            </div>

                            {{-- ALPINE.JS ACTIONS DROPDOWN --}}
                            <div class="dropdown" x-data="{ open: false }" @click.outside="open = false" 
                                 :class="{ 'order-card-dropdown-open': open }">
                                <button class="btn btn-sm btn-outline-dark" type="button" @click.stop="open = !open"
                                    aria-expanded="false">
                                    <i class="fa fa-ellipsis-vertical"></i> Actions
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" :class="{ 'show': open }">
                                    <li><a class="dropdown-item text-primary" href="{{ route('orders.print', $order) }}">
                                        <i class="fa fa-print me-2"></i>Print</a>
                                    </li>
                                    <li><a class="dropdown-item text-info" href="{{ route('orders.show', $order) }}">
                                        <i class="fa fa-eye me-2"></i>View</a>
                                    </li>
                                    @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                                        <li><a class="dropdown-item text-warning" href="{{ route('orders.edit', $order) }}">
                                            <i class="fa fa-edit me-2"></i>Edit</a>
                                        </li>
                                        <li>
                                            <form action="{{ route('orders.destroy', $order) }}" method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this order? This action cannot be undone.')" class="m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="fa fa-trash me-2"></i> Delete
                                                </button>
                                            </form>
                                        </li>
                                    @endif
                                    @if (in_array(auth()->user()->role, ['admin', 'staff', 'tailor']))
                                    <li><a class="dropdown-item text-success" style="cursor: pointer" data-bs-toggle="modal"
                                            data-bs-target="#assignModal{{ $order->id }}">
                                        <i class="fa-solid fa-people-arrows me-2"></i> Assign To</a>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @include('orders.assign', ['order' => $order, 'tailors' => $tailors])
        @endforeach
    @else
        <div class="col-12">
            <div class="alert alert-info text-center" role="alert">
                No orders found matching your criteria.
            </div>
        </div>
    @endif

    <div data-page="{{ $orders->currentPage() }}" data-last-page="{{ $orders->lastPage() }}" hidden></div>
</div>

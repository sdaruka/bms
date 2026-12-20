@extends('layouts.main')

@section('title', 'Orders')

@section('content')
    <div class="container-fluid">
        <div x-data="ordersList()" x-init="init()">
            {{-- Offline Mode Indicator --}}
            <template x-if="isOffline">
                <div class="alert alert-warning d-flex align-items-center justify-content-between mb-3" role="alert">
                    <div>
                        <i class="fa fa-wifi-slash me-2"></i>
                        <strong>Offline Mode</strong> - Viewing cached data. Some features may be limited.
                    </div>
                    <template x-if="navigator.onLine">
                        <button @click="syncData()" class="btn btn-sm btn-success" :disabled="syncing">
                            <i class="fa fa-sync" :class="{'fa-spin': syncing}"></i>
                            <span x-text="syncing ? 'Syncing...' : 'Sync Now'"></span>
                        </button>
                    </template>
                </div>
            </template>

            {{-- Search and Filter Form --}}
            <form @submit.prevent="refreshOrders()" class="mb-4 p-3 bg-light rounded shadow-sm">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-2 mb-md-0">
                            <h2 class="fw-bold mb-0">Orders</h2>
                            <div class="dropdown ms-2">
                                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-filter me-1"></i> <span x-text="currentStatus || 'All'"></span>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('')" :class="{'active': !currentStatus}">All (Default)</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                                    <li><a class="dropdown-item text-warning" href="#" @click.prevent="filterByStatus('Pending Approval')" :class="{'active': currentStatus === 'Pending Approval'}"><i class="fa fa-clock me-1"></i> Pending Approval</a></li>
                                    @endif
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('Pending')" :class="{'active': currentStatus === 'Pending'}">Pending</a></li>
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('In Progress')" :class="{'active': currentStatus === 'In Progress'}">In Progress</a></li>
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('Assigned')" :class="{'active': currentStatus === 'Assigned'}">Assigned</a></li>
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('Alteration')" :class="{'active': currentStatus === 'Alteration'}">Alteration</a></li>
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('Completed')" :class="{'active': currentStatus === 'Completed'}">Completed</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-success" href="#" @click.prevent="filterByStatus('Delivered')" :class="{'active': currentStatus === 'Delivered'}">Delivered</a></li>
                                    <li><a class="dropdown-item text-danger" href="#" @click.prevent="filterByStatus('Cancelled')" :class="{'active': currentStatus === 'Cancelled'}">Cancelled</a></li>
                                    <li><a class="dropdown-item text-danger" href="#" @click.prevent="filterByStatus('Rejected')" :class="{'active': currentStatus === 'Rejected'}">Rejected</a></li>
                                    <li><a class="dropdown-item" href="#" @click.prevent="filterByStatus('All')" :class="{'active': currentStatus === 'All'}">Show Everything</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="d-flex flex-column flex-md-row">
                            <input type="text" x-model="searchQuery" name="search"
                                class="form-control me-md-2 mb-2 mb-md-0"
                                placeholder="Search by customer name or order number">
                            <input type="date" x-model="searchDate" name="search_date"
                                class="form-control me-md-2 mb-2 mb-md-0" />
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 col-md-2 text-md-end">
                        @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                            <a href="{{ route('orders.create') }}" class="btn btn-warning w-100 w-md-auto">
                                <i class="fa-solid fa-boxes-stacked me-2"></i>New Order
                            </a>
                        @elseif (auth()->user()->role == 'customer')
                            <a href="{{ route('orders.customer.create') }}" class="btn btn-primary w-100 w-md-auto">
                                <i class="fa-solid fa-cart-plus me-2"></i>Place Order
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Loading and No Orders Found messages --}}
            <template x-if="loading && orders.length === 0">
                <div class="text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3">Loading orders...</p>
                </div>
            </template>

            <template x-if="!loading && orders.length === 0">
                <div class="alert alert-info text-center" role="alert">
                    No orders found matching your criteria.
                </div>
            </template>

            {{-- Orders List --}}
            {{-- Orders Grid (Managed by Alpine's x-for) --}}
            <div class="row g-3 orders-grid">
                <template x-for="order in orders" :key="order.id">
                    <div class="col-12 col-md-6 col-lg-4 card-order">
                        <div class="card h-100"
                            :class="{
                                'border-danger shadow-sm': isOverdue(order),
                                'border-warning shadow-sm': isPendingSoon(order)
                            }">
                            <div class="card-body d-flex flex-column">
                                <a class="order-card-link text-decoration-none flex-grow-1" :href="`{{ url('/orders') }}/${order.id}`">
                                    <h5 class="card-title d-flex justify-content-between align-items-center">
                                        <span>Order #<span x-text="order.order_number"></span></span>
                                        <span>
                                            <span class="badge"
                                                :class="{
                                                    'bg-primary': order.status === 'Assigned',
                                                    'bg-info': order.status === 'Completed',
                                                    'bg-warning text-dark': order.status === 'Pending',
                                                    'bg-danger': order.status === 'Cancelled',
                                                    'bg-dark': order.status === 'Alteration',
                                                    'bg-success': order.status === 'Delivered',
                                                    'bg-light text-info': order.status === 'In Progress',
                                                    'border border-warning text-warning': order.status === 'Pending Approval',
                                                    'bg-danger bg-opacity-75': order.status === 'Rejected',
                                                    'bg-secondary': !['Assigned', 'Pending', 'Completed', 'Cancelled',
                                                        'Alteration', 'Delivered', 'In Progress', 'Pending Approval', 'Rejected'
                                                    ].includes(order.status)
                                                }"
                                                x-text="order.status">
                                            </span>
                                            <template
                                                x-if="order.status === 'Assigned' || (order.status === 'Alteration' && order.artisan)">
                                                <p class="text-muted small d-block mt-1"
                                                    x-text="order.artisan?.name || 'Unknown Tailor'"></p>
                                            </template>
                                        </span>
                                    </h5>
                                    <h6 class="card-subtitle mb-2">
                                        Customer: <span x-text="order.user.name"></span>
                                        <template x-if="order.user.role != 'admin' && order.user.role != 'staff'">
                                            | <span x-text="order.user.phone"></span>
                                        </template>
                                    </h6>
                                    <p class="card-text mb-1">
                                        <strong>Item(s):</strong>
                                        <template x-if="order.items && order.items.length > 0">
                                            <span x-text="order.items.map(i => i.product ? i.product.name : '').filter(n => n).join(', ')"></span>
                                        </template>
                                        <template x-if="!order.items || order.items.length === 0">
                                            <span class="text-muted small">—</span>
                                        </template>
                                    </p>
                                    <p class="card-text mb-1">
                                        <strong>Order Date:</strong>
                                        <span x-text="formatDate(order.order_date)"></span>
                                        <!--<template x-if="isOverdue(order)">-->
                                        <!--    <span class="badge bg-danger ms-2">Overdue</span>-->
                                        <!--</template>-->
                                        <!--<template x-if="isPendingSoon(order)">-->
                                        <!--    <span class="badge bg-warning ms-2">Pending Soon</span>-->
                                        <!--</template>-->
                                    </p>
                                    <p class="card-text mb-1">
                                        <strong>Delivery Date:</strong>
                                        <span x-text="formatDate(order.delivery_date)"></span>
                                        <template x-if="isOverdue(order)">
                                            <span class="badge bg-danger ms-2">Overdue</span>
                                        </template>
                                        <template x-if="isPendingSoon(order)">
                                            <span class="badge bg-warning ms-2">Pending Soon</span>
                                        </template>
                                    </p>
                                    @if (in_array(auth()->user()->role, ['admin', 'staff', 'customer']))
                                        <p class="card-text mb-3">
                                            <strong>Total:</strong> ₹<span
                                                x-text="formatCurrency(order.total_amount)"></span>
                                        </p>
                                    @endif
                                    {{-- Rejection reason for customer --}}
                                    <template x-if="order.status === 'Rejected' && order.rejection_reason">
                                        <p class="card-text mb-1 text-danger small">
                                            <strong><i class="fa fa-ban me-1"></i>Reason:</strong>
                                            <span x-text="order.rejection_reason"></span>
                                        </p>
                                    </template>
                                </a>

                                <div class="order-card-actions mt-auto d-flex justify-content-between align-items-center">
                            {{-- Approve/Reject buttons for admin/staff on Pending Approval orders --}}
                            @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                            <template x-if="order.status === 'Pending Approval'">
                                <div class="d-flex gap-2 w-100 mb-2">
                                    <button type="button" class="btn btn-sm btn-success flex-fill"
                                        @click.prevent="openApproveRejectModal(order)">
                                        <i class="fa fa-check me-1"></i> Review & Approve
                                    </button>
                                </div>
                            </template>
                            @endif
                            {{-- ALPINE.JS STATUS DROPDOWN --}}
                            <div class="dropdown" x-data="{ open: false, orderStatus: order.status }" @click.outside="open = false"
                                 :class="{ 'order-card-dropdown-open': open }">
                                @if (auth()->user()->role !== 'customer')
                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                    @click.stop="open = !open" aria-expanded="false">
                                    Update Status
                                </button>
                                @endif
                                <ul class="dropdown-menu" :class="{ 'show': open }">
                                    @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                                        @foreach (['Pending', 'Completed', 'Cancelled', 'Alteration', 'Delivered', 'In Progress'] as $s)
                                            <li>
                                                <button type="button" class="dropdown-item"
                                                    @click.stop="updateOrderStatus(order.id, '{{ $s }}'); orderStatus = '{{ $s }}'; open = false;">
                                                    {{ $s }}
                                                </button>
                                            </li>
                                        @endforeach
                                    @else
                                        @foreach (['Assigned', 'Completed', 'In Progress'] as $s)
                                            <li>
                                                <button type="button" class="dropdown-item"
                                                    @click.stop="updateOrderStatus(order.id, '{{ $s }}'); orderStatus = '{{ $s }}'; open = false;">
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
                                    <li><a class="dropdown-item text-primary"
                                            :href="`{{ url('/orders') }}/${order.id}/print`">
                                            <i class="fa fa-print me-2"></i>Print</a>
                                    </li>
                                    <li><a class="dropdown-item text-info" :href="`{{ url('/orders') }}/${order.id}`">
                                            <i class="fa fa-eye me-2"></i>View</a>
                                    </li>
                                    @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
                                        <li><a class="dropdown-item text-warning"
                                                :href="`{{ url('/orders') }}/${order.id}/edit`">
                                                <i class="fa fa-edit me-2"></i>Edit</a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item text-danger"
                                                @click.stop="deleteOrder(order.id)">
                                                <i class="fa fa-trash me-2"></i> Delete
                                            </button>
                                        </li>
                                    @endif
                                    <li>
                                        @if (in_array(auth()->user()->role, ['admin', 'staff', 'tailor']))
                                        <button type="button" class="dropdown-item text-success"
                                            @click.stop.prevent="openAssignModal(order)">
                                            <i class="fa-solid fa-people-arrows me-2"></i> Assign To
                                        </button>
                                        @endif
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </template>
        </div>

        {{-- Load More button for mobile --}}
        <template x-if="hasMorePages && !isDesktop()">
            <div class="text-center mt-4">
                <button @click="loadMoreOrders()" :disabled="loading" class="btn btn-primary">
                    <span x-show="loading" class="spinner-border spinner-border-sm me-2" role="status"
                        aria-hidden="true"></span>
                    <span x-text="loading ? 'Loading...' : 'Load More'"></span>
                </button>
            </div>
        </template>

        {{-- Desktop Pagination Links --}}
        <template x-if="isDesktop()">
            <div class="d-flex justify-content-center mt-4" x-html="paginationHtml" @click="handlePaginationClick($event)">
            </div>
        </template>

        {{-- SINGLE GLOBAL ASSIGN MODAL (Moved outside x-for) --}}
        <div class="modal fade" id="assignModal" tabindex="-1" aria-labelledby="assignModalLabel" aria-hidden="true"
            x-ref="assignModalElement">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="assignModalLabel">Assign Order <span
                                x-text="selectedOrder?.order_number ? '#' + selectedOrder.order_number : ''"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    {{-- The form's x-data now correctly uses selectedOrder?.artisan_id or selectedOrder?.tailor_id --}}
                    <form x-data="{ assignedTailorId: $store.ordersData.selectedOrder?.artisan_id || $store.ordersData.selectedOrder?.tailor_id }" @submit.prevent="assignOrderToTailor()">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="tailorSelect" class="form-label">Select Tailor</label>
                                <select class="form-select" id="tailorSelect" x-model="assignedTailorId" required>
                                    <option value="">-- Select Tailor --</option>
                                    {{-- Use $store.ordersData.tailors --}}
                                    <template x-for="tailor in $store.ordersData.tailors" :key="tailor.id">
                                        <option :value="tailor.id" x-text="tailor.name"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Assign</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        {{-- Delivery Modal --}}
        @include('orders.partial.deliverymodal')
        {{-- Approve/Reject Modal --}}
        @if (auth()->user()->role == 'admin' || auth()->user()->role == 'staff')
            @include('orders.partial.approve-reject-modal')
        @endif
    </div>
    </div>

    <script>
        // Create an Alpine Store for shared data like selectedOrder and tailors
        document.addEventListener('alpine:init', () => {
            Alpine.store('ordersData', {
                orders: @json($orders->items()),
                nextPageUrl: @json($orders->nextPageUrl()),
                hasMorePages: @json($orders->hasMorePages()),
                loading: false,
                searchQuery: '{{ request('search') }}',
                searchDate: '{{ request('search_date') }}',
                currentStatus: '{{ request('status') }}',
                paginationHtml: `{!! $orders->links('pagination::bootstrap-5')->toHtml() !!}`,
                selectedOrder: null, // Holds the order currently selected for assignment
                tailors: @json($tailors), // Pass tailors data from Blade
            });
        });


function deliveryModal() {
    return {
        show: false,
        orderId: null,
        selectedOrder: null,
        items: [],
        deliveredItems: [],
        amountPaid: '',
        additionalDiscount: '',
        loading: false,
        showToast: false,
        toastMessage: '',

        init() {
            window.addEventListener('open-delivery-modal', (e) => {
                this.open(e.detail.orderId);
            });
        },

        open(id) {
            this.orderId = id;
            this.show = true;
            this.items = [];
            this.deliveredItems = [];
            this.amountPaid = '';
            this.additionalDiscount = '';
            this.loading = false;
            
            // Find order details from the store
            this.selectedOrder = Alpine.store('ordersData').orders.find(o => o.id === id);
        },

        close() {
            this.show = false;
            this.items = [];
            this.deliveredItems = [];
            this.selectedOrder = null;
        },

        formatCurrency(amount) {
            if (typeof amount === 'undefined' || amount === null) return '0.00';
            return parseFloat(amount).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        markFullyDelivered() {
            this.loading = true;
            fetch(`${window.APP_URL}/orders/${this.orderId}/mark-delivered`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ 
                    fully: true,
                    amount_paid: this.amountPaid,
                    discount: this.additionalDiscount
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.toastMessage = data.message || 'Order marked as fully delivered';
                    this.showToast = true;
                    window.dispatchEvent(new CustomEvent('order-status-updated', {
                        detail: { orderId: this.orderId, status: 'Delivered' }
                    }));
                    
                    // Update the order in the store if needed
                    const storeOrders = Alpine.store('ordersData').orders;
                    const index = storeOrders.findIndex(o => o.id === this.orderId);
                    if (index !== -1) {
                        storeOrders[index].status = 'Delivered';
                        storeOrders[index].received = parseFloat(storeOrders[index].received || 0) + parseFloat(this.amountPaid || 0);
                        storeOrders[index].discount = parseFloat(storeOrders[index].discount || 0) + parseFloat(this.additionalDiscount || 0);
                    }

                    setTimeout(() => this.close(), 1000);
                } else {
                    alert(data.message || 'Error updating order');
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred');
            })
            .finally(() => {
                this.loading = false;
            });
        },

        loadItems() {
            this.loading = true;
            fetch(`${window.APP_URL}/orders/${this.orderId}/items`)
                .then(res => res.json())
                .then(data => {
                    if (Array.isArray(data.items)) {
                        this.items = data.items;
                        this.deliveredItems = data.items
                            .filter(item => item.is_delivered == true)
                            .map(item => item.id);
                    }
                })
                .finally(() => {
                    this.loading = false;
                });
        },

        submitPartialDelivery() {
            this.loading = true;
            fetch(`${window.APP_URL}/orders/${this.orderId}/partial-delivery`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ delivered: this.deliveredItems })
            })
            .then(res => res.json())
            .then(data => {
                this.toastMessage = 'Status updated';
                this.showToast = true;
                window.dispatchEvent(new CustomEvent('order-status-updated', {
                    detail: { orderId: this.orderId, status: data.status || 'Partially Delivered' }
                }));
                setTimeout(() => this.close(), 1000);
            })
            .finally(() => {
                this.loading = false;
            });
        }
    };
}



        function ordersList() {
            return {
                isOffline: false,
                syncing: false,
                
                async init() {
                    // Initialize orders from the Alpine store
                    this.orders = Alpine.store('ordersData').orders;
                    this.nextPageUrl = Alpine.store('ordersData').nextPageUrl;
                    this.hasMorePages = Alpine.store('ordersData').hasMorePages;
                    this.loading = Alpine.store('ordersData').loading;
                    this.searchQuery = Alpine.store('ordersData').searchQuery;
                    this.searchDate = Alpine.store('ordersData').searchDate;
                    this.currentStatus = Alpine.store('ordersData').currentStatus;
                    this.paginationHtml = Alpine.store('ordersData').paginationHtml;

                    // Track offline status
                    this.isOffline = !navigator.onLine;
                    window.addEventListener('online', () => { 
                        this.isOffline = false;
                        console.log('[Orders] Back online');
                    });
                    window.addEventListener('offline', () => { 
                        this.isOffline = true;
                        console.log('[Orders] Gone offline');
                    });

                    // Save orders and tailors to offline DB if online
                    if (navigator.onLine) {
                        if (this.orders.length > 0) await OfflineDB.saveOrders(this.orders);
                        if (this.tailors.length > 0) await OfflineDB.saveTailors(this.tailors);
                    } else if (!navigator.onLine) {
                        // Try to load from offline DB
                        this.isOffline = true;
                        const offlineOrders = await OfflineDB.getOrders();
                        if (offlineOrders.length > 0) this.orders = offlineOrders;
                        
                        const offlineTailors = await OfflineDB.getTailors();
                        if (offlineTailors.length > 0) {
                            Alpine.store('ordersData').tailors = offlineTailors;
                        }
                    }

                    if (!this.isDesktop()) {
                        window.addEventListener('scroll', this.debounce(() => {
                            const {
                                scrollTop,
                                scrollHeight,
                                clientHeight
                            } = document.documentElement;
                            const nearBottom = scrollTop + clientHeight >= scrollHeight - 300;
                            if (nearBottom && !this.loading && this.hasMorePages) {
                                this.loadMoreOrders();
                            }
                        }, 200));
                    }
                    this.updateUrl();
                },

                // Proxy properties to the store
                get orders() {
                    return Alpine.store('ordersData').orders;
                },
                set orders(value) {
                    Alpine.store('ordersData').orders = value;
                },
                get nextPageUrl() {
                    return Alpine.store('ordersData').nextPageUrl;
                },
                set nextPageUrl(value) {
                    Alpine.store('ordersData').nextPageUrl = value;
                },
                get hasMorePages() {
                    return Alpine.store('ordersData').hasMorePages;
                },
                set hasMorePages(value) {
                    Alpine.store('ordersData').hasMorePages = value;
                },
                get loading() {
                    return Alpine.store('ordersData').loading;
                },
                set loading(value) {
                    Alpine.store('ordersData').loading = value;
                },
                get searchQuery() {
                    return Alpine.store('ordersData').searchQuery;
                },
                set searchQuery(value) {
                    Alpine.store('ordersData').searchQuery = value;
                },
                get searchDate() {
                    return Alpine.store('ordersData').searchDate;
                },
                set searchDate(value) {
                    Alpine.store('ordersData').searchDate = value;
                },
                get currentStatus() {
                    return Alpine.store('ordersData').currentStatus;
                },
                set currentStatus(value) {
                    Alpine.store('ordersData').currentStatus = value;
                },
                get paginationHtml() {
                    return Alpine.store('ordersData').paginationHtml;
                },
                set paginationHtml(value) {
                    Alpine.store('ordersData').paginationHtml = value;
                },
                get selectedOrder() {
                    return Alpine.store('ordersData').selectedOrder;
                },
                set selectedOrder(value) {
                    Alpine.store('ordersData').selectedOrder = value;
                },
                get tailors() {
                    return Alpine.store('ordersData').tailors;
                }, // Just a getter, as tailors are static

                isDesktop() {
                    return window.innerWidth >= 768;
                },

                debounce(func, delay) {
                    let timeout;
                    return function(...args) {
                        const context = this;
                        clearTimeout(timeout);
                        timeout = setTimeout(() => func.apply(context, args), delay);
                    };
                },

                buildQueryParams(page = 1) {
                    const params = new URLSearchParams();
                    if (this.searchQuery) params.append('search', this.searchQuery);
                    if (this.searchDate) params.append('search_date', this.searchDate);
                    if (this.currentStatus) params.append('status', this.currentStatus);
                    params.append('page', page);
                    return params.toString();
                },

                async syncData() {
                    if (!navigator.onLine) {
                        alert('You are offline. Please connect to the internet to sync.');
                        return;
                    }
                    
                    this.syncing = true;
                    try {
                        const result = await OfflineDB.syncAllData();
                        if (result.success) {
                            console.log('[Orders] Sync successful:', result.timestamp);
                            // Refresh orders from synced data
                            await this.refreshOrders();
                            this.isOffline = false;
                        } else {
                            console.error('[Orders] Sync failed:', result.error);
                            alert('Sync failed: ' + result.error);
                        }
                    } catch (error) {
                        console.error('[Orders] Sync error:', error);
                        alert('Sync error: ' + error.message);
                    } finally {
                        this.syncing = false;
                    }
                },

                updateUrl(page = 1) {
                    const url = new URL(window.location.href);
                    const params = this.buildQueryParams(page);
                    url.search = params;
                    history.replaceState(null, '', url.toString());
                },

                async refreshOrders() {
                    this.loading = true;
                    this.orders = [];
                    this.nextPageUrl = null;
                    this.hasMorePages = false;

                    // Check if offline
                    if (!navigator.onLine) {
                        try {
                            // Load all orders from IndexedDB
                            let offlineOrders = await OfflineDB.getOrders();
                            
                            // Client-side filtering
                            if (this.currentStatus && this.currentStatus !== 'All') {
                                offlineOrders = offlineOrders.filter(o => o.status === this.currentStatus);
                            } else if (!this.currentStatus) {
                                // Default behavior: Hide Cancelled and Delivered
                                offlineOrders = offlineOrders.filter(o => o.status !== 'Delivered' && o.status !== 'Cancelled');
                            }
                            
                            if (this.searchQuery) {
                                const query = this.searchQuery.toLowerCase();
                                offlineOrders = offlineOrders.filter(o => 
                                    o.order_number?.toLowerCase().includes(query) ||
                                    o.user?.name?.toLowerCase().includes(query) ||
                                    o.user?.phone?.includes(query)
                                );
                            }
                            
                            if (this.searchDate) {
                                offlineOrders = offlineOrders.filter(o => 
                                    o.order_date?.startsWith(this.searchDate)
                                );
                            }
                            
                            // Sort by created_at desc
                            offlineOrders.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
                            
                            this.orders = offlineOrders;
                            this.loading = false;
                            console.log('[Orders] Loaded from offline DB:', offlineOrders.length);
                            return;
                        } catch (error) {
                            console.error('[Orders] Offline load failed:', error);
                            this.loading = false;
                            return;
                        }
                    }

                    // Online - fetch from server
                    const params = this.buildQueryParams(1);
                    const url = `{{ route('orders.index') }}?${params}`;

                    try {
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                        const data = await response.json();
                        this.orders = data.data;
                        this.nextPageUrl = data.next_page_url;
                        this.hasMorePages = data.has_more_pages;
                        this.paginationHtml = data.pagination;
                        this.updateUrl(data.current_page);
                        
                        // Save to offline DB
                        await OfflineDB.saveOrders(this.orders);
                    } catch (error) {
                        console.error("Error refreshing orders:", error);
                    } finally {
                        this.loading = false;
                    }
                },

                async loadMoreOrders() {
                    if (!this.hasMorePages || this.loading || !this.nextPageUrl) {
                        return;
                    }
                    this.loading = true;
                    const urlObj = new URL(this.nextPageUrl);
                    const nextPage = urlObj.searchParams.get('page');
                    const params = this.buildQueryParams(nextPage);

                    try {
                        const response = await fetch(`${urlObj.origin}${urlObj.pathname}?${params}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                        const data = await response.json();
                        this.orders = [...this.orders, ...data.data];
                        this.nextPageUrl = data.next_page_url;
                        this.hasMorePages = data.has_more_pages;
                        this.updateUrl(data.current_page);
                    } catch (error) {
                        console.error("Error loading more orders:", error);
                    } finally {
                        this.loading = false;
                    }
                },

                formatDate(dateString) {
                    if (!dateString) return 'N/A';
                    const date = new Date(dateString);
                    const day = String(date.getDate()).padStart(2, '0');
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const year = date.getFullYear();
                    return `${day}/${month}/${year}`;
                },

                formatCurrency(amount) {
                    if (typeof amount === 'undefined' || amount === null) return '0.00';
                    return parseFloat(amount).toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                isOverdue(order) {
                    const deliveryDate = new Date(order.delivery_date);
                    const now = new Date();
                    return deliveryDate < now && order.status !== 'Completed' && order.status !== 'Delivered';
                },

                isPendingSoon(order) {
                    const deliveryDate = new Date(order.delivery_date);
                    const now = new Date();
                    const threeDaysFromNow = new Date();
                    threeDaysFromNow.setDate(now.getDate() + 3);
                    return deliveryDate > now && deliveryDate <= threeDaysFromNow && order.status !== 'Completed';
                },

                async updateOrderStatus(orderId, newStatus) {
                    this.orderStatus = newStatus;
                    this.open = false;

                    if (newStatus === 'Delivered') {
                        // Trigger delivery modal
                        window.dispatchEvent(new CustomEvent('open-delivery-modal', {
                            detail: {
                                orderId
                            }
                        }));
                    } else {
                        try {
                            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

                            const response = await fetch(`${window.APP_URL}/orders/${orderId}/updatestatus`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                body: JSON.stringify({
                                    status: newStatus
                                })
                            });
                            
                            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

                            this.orders = this.orders.map(order =>
                                order.id === orderId ? {
                                    ...order,
                                    status: newStatus
                                } : order
                            );
                        } catch (error) {
                            console.error('Error updating order status:', error);
                            alert('Failed to update status.');
                        }
                    }
                },

                filterByStatus(status) {
                    this.currentStatus = status;
                    this.refreshOrders();
                },
                
                handlePaginationClick(e) {
                    const link = e.target.closest('a');
                    if (!link) return;
                    e.preventDefault();
                    const url = link.href;
                    if (url) {
                        this.fetchOrdersByUrl(url);
                    }
                },

                async fetchOrdersByUrl(url) {
                    this.loading = true;
                    try {
                        const response = await fetch(url, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                        const data = await response.json();
                        this.orders = data.data;
                        this.nextPageUrl = data.next_page_url;
                        this.hasMorePages = data.has_more_pages;
                        this.paginationHtml = data.pagination;
                        
                        // Update URL without reloading
                        history.pushState(null, '', url);
                        
                        // Scroll to top of list
                        document.querySelector('.orders-grid')?.scrollIntoView({ behavior: 'smooth' });
                    } catch (error) {
                        console.error("Error fetching orders:", error);
                        alert("Failed to load page.");
                    } finally {
                        this.loading = false;
                    }
                },


                async deleteOrder(orderId) {
    if (!confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
        return;
    }
    try {
        const url = `${window.APP_URL}/orders/${orderId}`; // Use a more RESTful URL
        const response = await fetch(url, {
            method: 'DELETE', // Use the DELETE method
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json', // Specify content type
                'Accept': 'application/json' // Expect JSON response
            }
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || `HTTP error! status: ${response.status}`);
        }

        this.orders = this.orders.filter(order => order.id !== orderId);
        alert(data.status || 'Order deleted successfully!');
    } catch (error) {
        console.error('Error deleting order:', error);
        alert('Failed to delete order. ' + error.message);
    }
},

                // New: Function to open the assign modal
                openAssignModal(order) {
                    this.selectedOrder = order; // Set the selected order data in the store
                    // Access the modal element using x-ref and manually show it
                    const assignModalElement = this.$refs.assignModalElement;
                    if (assignModalElement) {
                        const modal = new bootstrap.Modal(assignModalElement);
                        modal.show();
                    } else {
                        console.error('Assign modal element not found!');
                    }
                },


                // New: Function to handle assigning order to tailor
                async assignOrderToTailor() {
                    if (!this.selectedOrder) return;

                    const assignedTailorId = this.$el.querySelector('#tailorSelect').value;

                    if (!assignedTailorId) {
                        alert('Please select a tailor.');
                        return;
                    }

                    try {
                        // Corrected URL generation using Laravel's route helper
                        // const assignUrl = `{{ route('orders.assign', ['order' => ':orderId']) }}`.replace(
                        //     ':orderId',
                        //     this.selectedOrder.id);
                        const assignUrlTemplate = @json(route('orders.assign', ['order' => '__ORDER_ID__']));
const assignUrl = assignUrlTemplate.replace('__ORDER_ID__', this.selectedOrder.id);
                        const response = await fetch(assignUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept' : 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                tailor_id: assignedTailorId
                            })
                        });

                        if (!response.ok) {
                            const errorData = await response.json();
                            throw new Error(
                                `HTTP error! status: ${response.status}, message: ${errorData.message || 'Unknown error'}`
                            );
                        }

                        const updatedOrder = await response.json();
                        this.orders = this.orders.map(order =>
                            order.id === updatedOrder.id ? {
                                ...order,
                                ...updatedOrder
                            } : order
                        );

                        const modal = bootstrap.Modal.getInstance(this.$refs.assignModalElement);
                        if (modal) modal.hide();

                        alert('Order assigned successfully!');
                    } catch (error) {
                        console.error('Error assigning order:', error);
                        alert('Failed to assign order: ' + error.message);
                    }
                }
            };
        }
    </script>

    <style>
        @media (max-width: 767.98px) {
            .pagination {
                display: none !important;
            }
        }
    </style>
@endsection

@extends('layouts.main')
@section('title', 'New Order')
@section('content')

<div x-data="orderForm(false)" x-init="init()">
    <form
        action="{{ route('orders.store') }}"
        method="POST"
        enctype="multipart/form-data"
        x-ref="orderForm"
        @submit.prevent="submitForm"
    >
        @csrf

        <div class="container">
            <h2 class="mb-4">Place New Order</h2>

            {{-- Error Messages --}}
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $msg)
                            <li>{{ $msg }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if (session('status'))
                <div class="alert alert-info">{{ session('status') }}</div>
            @endif

            {{-- Partials --}}
            @include('orders.partial.customer')
            @include('orders.partial.items')
            @include('products.product-modal')
            @include('orders.partial.invoice')

            <button type="submit" class="btn btn-danger w-100 mt-4">
                <i class="fa fa-save me-2"></i> Place Order
            </button>
        </div>
    </form>

    {{-- Customer Modal --}}
    <div 
        class="modal fade" 
        :class="{ 'show d-block': showModal }" 
        x-show="showModal" 
        style="background: rgba(0,0,0,0.5);" 
        id="newCustomerModal" 
        tabindex="-1"
        @keydown.escape.window="showModal = false; resetNewCustomerForm();"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Add New Customer</h5>
                    <button type="button" class="btn-close btn-close-white" @click="showModal = false; resetNewCustomerForm();"></button>
                </div>
                <div class="modal-body">
                    {{-- General Error Message --}}
                    <template x-if="customerErrorMessage">
                        <div class="alert alert-danger mb-3" x-text="customerErrorMessage"></div>
                    </template>

                    {{-- Name Field --}}
                    <div class="mb-3">
                        <label for="newCustomerName" class="form-label fw-bold">Customer Name</label>
                        <input type="text" id="newCustomerName" x-model="newCustomer.name"
                               class="form-control"
                               :class="{'is-invalid': customerErrors.name}"
                               placeholder="Customer Name">
                        <template x-if="customerErrors.name">
                            <div class="invalid-feedback" x-text="customerErrors.name[0]"></div>
                        </template>
                    </div>

                    {{-- Phone Field --}}
                    <div class="mb-3">
                        <label for="newCustomerPhone" class="form-label fw-bold">Phone</label>
                        <input type="text" id="newCustomerPhone" x-model="newCustomer.phone"
                               class="form-control"
                               :class="{'is-invalid': customerErrors.phone}"
                               placeholder="Phone (e.g., 1234567890)">
                        <template x-if="customerErrors.phone">
                            <div class="invalid-feedback" x-text="customerErrors.phone[0]"></div>
                        </template>
                    </div>

                    {{-- Country Code Field --}}
                    <div class="mb-3">
                        <label for="newCustomerCountryCode" class="form-label fw-bold">Country Code</label>
                        <input type="text" id="newCustomerCountryCode" x-model="newCustomer.country_code"
                               class="form-control"
                               :class="{'is-invalid': customerErrors.country_code}"
                               placeholder="+91">
                        <template x-if="customerErrors.country_code">
                            <div class="invalid-feedback" x-text="customerErrors.country_code[0]"></div>
                        </template>
                    </div>

                    {{-- Customer Group --}}
                    <div class="mb-0">
                        <label for="new-customer-group" class="form-label fw-bold">Customer Group</label>
                        <select id="new-customer-group" class="form-select" x-model="newCustomer.customer_group_id">
                            <option value="">-- Select Group --</option>
                            <template x-for="group in customerGroups" :key="group.id">
                                <option :value="group.id" x-text="group.name"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" @click="showModal = false; resetNewCustomerForm();">Cancel</button>
                    <button type="button" class="btn btn-danger" @click="createCustomer()" :disabled="isLoading">
                        <span x-show="!isLoading">Save Customer</span>
                        <span x-show="isLoading"><i class="fas fa-spinner fa-spin me-1"></i>Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Image Preview --}}
    {{-- This element seems to be a remnant, typically Alpine handles hover preview within the thumb-wrapper --}}
    {{-- <img x-show="hoveredPreview" :src="hoveredPreview" class="thumb-preview" @mousemove="..." @mouseleave="hoveredPreview = null"> --}}

    {{-- Measurement Picker Modal — outside <form>, controlled by Alpine x-show --}}
    @include('orders.partial.meas-picker-modal')

    @push('scripts')
        @include('orders.partial.alpine')
    @endpush
</div>
@endsection
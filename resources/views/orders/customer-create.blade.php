@extends('layouts.main')
@section('title', 'Place New Order')
@section('content')

<div x-data="customerOrderForm()" x-init="init()">
    <form
        action="{{ route('orders.customer.store') }}"
        method="POST"
        enctype="multipart/form-data"
        x-ref="orderForm"
        @submit.prevent="submitForm"
    >
        @csrf

        <div class="container">
            {{-- Header --}}
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="fw-bold mb-1"><i class="fa-solid fa-cart-plus me-2 text-primary"></i>Place New Order</h2>
                    <p class="text-muted mb-0">Select products, upload designs, and submit for approval</p>
                </div>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">
                    <i class="fa fa-arrow-left me-1"></i> Back
                </a>
            </div>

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

            {{-- Customer Info (Auto-filled) --}}
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body bg-dark text-white rounded">
                    <div class="row">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label class="form-label text-warning"><i class="fa fa-user me-1"></i> Customer</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" value="{{ auth()->user()->name }}" readonly>
                        </div>
                        <div class="col-md-3 mb-3 mb-md-0">
                            <label class="form-label text-warning"><i class="fa fa-phone me-1"></i> Phone</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" value="{{ auth()->user()->phone }}" readonly>
                        </div>
                        <div class="col-md-1 mb-3 mb-md-0">
                            <label class="form-label text-warning"><i class="fa fa-globe me-1"></i> Country Code</label>
                            <input type="text" class="form-control bg-secondary text-white border-0" value="{{ auth()->user()->country_code ?? '+91' }}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-warning"><i class="fa fa-calendar me-1"></i> Preferred Delivery Date</label>
                            <input type="date" name="delivery_date"
                                class="form-control @error('delivery_date') is-invalid @enderror"
                                value="{{ old('delivery_date', now()->addDays(10)->format('Y-m-d')) }}" required>
                            @error('delivery_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- AI Measurements --}}
            @if ($aiMeasurements && $aiMeasurements->count() > 0)
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fa-solid fa-robot me-2"></i>AI Body Measurements</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">Select an approved AI measurement analysis to auto-fill measurements for your order items:</p>
                        <div class="row g-3">
                            @foreach ($aiMeasurements as $analysis)
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="card border-{{ $loop->first ? 'primary' : 'secondary' }} h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-0">{{ optional($analysis->aiProvider)->name ?? 'AI Provider' }}</h6>
                                                <span class="badge bg-success">Approved</span>
                                            </div>
                                            <small class="text-muted d-block mb-2">{{ $analysis->model_name }} · {{ $analysis->created_at->format('M d, Y') }}</small>
                                            @if (isset($analysis->extracted_measurements['measurements_cm']) && is_array($analysis->extracted_measurements['measurements_cm']))
                                                <table class="table table-sm table-borderless mb-3">
                                                    <tbody>
                                                        @foreach ($analysis->extracted_measurements['measurements_cm'] as $key => $value)
                                                            <tr>
                                                                <td class="text-muted small">{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                                                <td class="text-end fw-semibold">
                                                                    @if ($value !== null) {{ number_format($value, 1) }} cm @else <span class="text-muted">-</span> @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @endif
                                            <button type="button" class="btn btn-outline-info btn-sm w-100"
                                                onclick="applyAiMeasurements({{ json_encode($analysis->extracted_measurements['measurements_cm'] ?? []) }})">
                                                <i class="fa-solid fa-copy me-1"></i> Apply to Items
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- Product Selector --}}
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fa-solid fa-shirt me-2"></i>Select Products</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-end g-2">
                        <div class="col-12 col-md-8">
                            <select x-model="selectedProduct" class="form-select border-primary shadow-sm">
                                <option value="">-- Choose a product --</option>
                                <template x-for="prod in products" :key="prod.id">
                                    <option :value="prod.id" x-text="prod.name"></option>
                                </template>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <button type="button" class="btn btn-primary w-100 fw-semibold" :disabled="!selectedProduct"
                                @click="addItem()">
                                <i class="fa fa-circle-plus me-1"></i> Add Item
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Items --}}
            <template x-for="(item, idx) in items" :key="item.uid">
                <div class="card mb-4 shadow-sm border-0">
                    <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
                        <div>
                            <strong x-text="item.name"></strong>
                            <span class="badge bg-primary ms-2" x-show="item.duplicate">Duplicate</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button class="btn btn-sm btn-outline-light" @click="item.isCollapsed = !item.isCollapsed" type="button">
                                <span x-text="item.isCollapsed ? 'Show' : 'Hide'"></span>
                            </button>
                            <button type="button" class="btn-close btn-close-white" @click="removeItem(idx)"></button>
                        </div>
                    </div>
                    <div class="card-body" x-show="!item.isCollapsed" x-collapse>
                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">

                        {{-- Measurements --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="fa fa-ruler-combined me-1 text-primary"></i> Measurements</label>
                            <div class="row">
                                <template x-for="(meas, mi) in item.measurements" :key="item.uid + '-' + meas.id">
                                    <div class="col-12 col-sm-6 col-md-3 mb-2">
                                        <div class="input-group">
                                            <span class="input-group-text bg-dark text-light" x-text="meas.name"></span>
                                            <input type="hidden" :name="`items[${idx}][measurements][${mi}][id]`" :value="meas.id">
                                            <input type="text" class="form-control"
                                                :name="`items[${idx}][measurements][${mi}][value]`"
                                                :placeholder="`e.g. 34`"
                                                x-model="meas.pivot ? meas.pivot.value : meas.value">
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Design Selection --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="fa fa-palette me-1 text-primary"></i> Select Designs</label>
                            <div class="d-flex flex-wrap gap-2">
                                <template x-for="design in item.designs" :key="design.id">
                                    <div class="thumb-wrapper position-relative border rounded p-2 text-center"
                                        style="cursor: pointer; width: 120px;"
                                        :class="{ 'border-danger border-2': item.selectedDesignIds.includes(design.id) }"
                                        @click="
                                            if (item.selectedDesignIds.includes(design.id)) {
                                                item.selectedDesignIds = item.selectedDesignIds.filter(d => d !== design.id)
                                            } else {
                                                item.selectedDesignIds.push(design.id)
                                            }
                                        ">
                                        <input type="checkbox" :value="design.id"
                                            x-model="item.selectedDesignIds" :name="`items[${idx}][design_ids][]`"
                                            class="form-check-input position-absolute top-0 end-0 m-1">
                                        <img :src="design.image_url" class="img-fluid mb-1 rounded"
                                            :alt="design.design_title" loading="lazy"
                                            style="height: 80px; object-fit: cover;">
                                        <div class="small mt-1" x-text="design.design_title"></div>
                                    </div>
                                </template>
                                <template x-if="item.designs.length === 0">
                                    <p class="text-muted small">No catalog designs available for this product.</p>
                                </template>
                            </div>
                        </div>

                        {{-- Custom Design Upload --}}
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><i class="fa fa-upload me-1 text-primary"></i> Upload Your Own Design</label>
                            <div class="row">
                                <div class="col-12 col-md-8">
                                    <input type="file" :id="`custom_design_input_${idx}`"
                                        :name="`items[${idx}][custom_design_images][]`" class="d-none" multiple
                                        accept="image/*" @change="handleCustomDesignUpload(idx, $event)">
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-primary"
                                            @click="document.getElementById(`custom_design_input_${idx}`).click()">
                                            <i class="fa-solid fa-upload me-2"></i> Upload File
                                        </button>
                                        <button type="button" class="btn btn-outline-info" @click="openCamera(idx)">
                                            <i class="fa-solid fa-camera me-2"></i> Camera
                                        </button>
                                    </div>
                                    <template x-if="item.customDesignFiles && item.customDesignFiles.length > 0">
                                        <div class="mt-2">
                                            <p class="mb-1 small text-muted">Selected file(s):</p>
                                            <ul class="list-unstyled mb-0">
                                                <template x-for="(file, fileIdx) in item.customDesignFiles" :key="file.name + fileIdx">
                                                    <li class="d-flex align-items-center justify-content-between">
                                                        <span class="small" x-text="file.name"></span>
                                                        <button type="button" class="btn btn-sm btn-close" @click="removeCustomDesign(idx, fileIdx)"></button>
                                                    </li>
                                                </template>
                                            </ul>
                                        </div>
                                    </template>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark text-light">Design Name</span>
                                        <input type="text" x-model="item.custom_design_title"
                                            :name="`items[${idx}][custom_design_title]`"
                                            class="form-control" placeholder="e.g. My Design">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Quantity & Notes --}}
                        <div class="row">
                            <div class="col-6 col-md-3 mb-2">
                                <div class="input-group">
                                    <span class="input-group-text bg-dark text-light">Qty</span>
                                    <input type="number" :name="`items[${idx}][quantity]`" x-model="item.quantity"
                                        class="form-control" min="1" value="1">
                                </div>
                            </div>
                            <div class="col-12 col-md-9 mb-2">
                                <textarea :name="`items[${idx}][narration]`" x-model="item.narration"
                                    class="form-control" rows="1"
                                    placeholder="Special instructions for this item (e.g., specific color, style notes)"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Empty State --}}
            <template x-if="items.length === 0">
                <div class="card border-dashed border-2 mb-4">
                    <div class="card-body text-center text-muted py-5">
                        <i class="fa-solid fa-boxes-stacked fa-3x mb-3 text-secondary"></i>
                        <h5>No items added yet</h5>
                        <p>Select a product above and click "Add Item" to get started.</p>
                    </div>
                </div>
            </template>

            {{-- Remarks --}}
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body">
                    <label class="form-label fw-semibold"><i class="fa fa-comment-dots me-1 text-primary"></i> Order Remarks</label>
                    <textarea name="remarks" x-model="remarks" class="form-control" rows="2"
                        placeholder="Any additional notes for your order..."></textarea>
                </div>
            </div>

            {{-- Info Notice --}}
            <div class="alert alert-info d-flex align-items-start mb-4">
                <i class="fa-solid fa-circle-info me-3 mt-1 fa-lg"></i>
                <div>
                    <strong>What happens next?</strong><br>
                    Your order will be reviewed by our team. Once approved, we'll start working on it.
                    You'll receive a notification when your order is approved.
                </div>
            </div>

            {{-- Submit --}}
            <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow" :disabled="items.length === 0 || isLoading">
                <template x-if="!isLoading">
                    <span><i class="fa fa-paper-plane me-2"></i> Submit Order for Approval</span>
                </template>
                <template x-if="isLoading">
                    <span><i class="fas fa-spinner fa-spin me-2"></i> Submitting...</span>
                </template>
            </button>
        </div>
    </form>

    {{-- Camera Modal --}}
    <div class="modal fade" :class="{ 'show d-block': showCameraModal }" x-show="showCameraModal"
        tabindex="-1" @keydown.escape.window="closeCamera()"
        style="display: none; background: rgba(0,0,0,0.8); z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bg-dark text-white border-primary shadow-lg">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-primary"><i class="fa-solid fa-camera me-2"></i>Camera</h5>
                    <button type="button" class="btn-close btn-close-white" @click="closeCamera()"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="position-relative bg-black" style="min-height: 300px;">
                        <video x-ref="videoElement" autoplay playsinline class="w-100" :class="{ 'd-none': capturedImage }"></video>
                        <canvas x-ref="canvasElement" class="d-none"></canvas>
                        <template x-if="capturedImage">
                            <div class="text-center p-3">
                                <img :src="capturedImage" class="img-fluid rounded border border-primary shadow">
                            </div>
                        </template>
                    </div>
                </div>
                <div class="modal-footer border-secondary justify-content-center">
                    <button type="button" class="btn btn-outline-light" @click="closeCamera()">
                        <i class="fa-solid fa-times me-2"></i> Close
                    </button>
                    <template x-if="!capturedImage">
                        <button type="button" class="btn btn-primary" @click="captureImage()">
                            <i class="fa-solid fa-camera-retro me-2"></i> Snap Photo
                        </button>
                    </template>
                    <template x-if="capturedImage">
                        <button type="button" class="btn btn-secondary" @click="capturedImage = null">
                            <i class="fa-solid fa-arrows-rotate me-2"></i> Retake
                        </button>
                    </template>
                    <template x-if="capturedImage">
                        <button type="button" class="btn btn-success" @click="attachCapturedImage()">
                            <i class="fa-solid fa-check me-2"></i> Use this Photo
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    window.customerOrderForm = function() {
        const products = @json($productsJson);
        return {
            products,
            items: [],
            selectedProduct: '',
            remarks: '',
            isLoading: false,

            // Camera
            showCameraModal: false,
            videoStream: null,
            capturedImage: null,
            currentItemIndexForCamera: null,

            init() {},

            addItem() {
                const prod = this.products.find(p => p.id == this.selectedProduct);
                if (!prod) return;
                this.items.push({
                    uid: Date.now() + '-' + Math.random(),
                    product_id: prod.id,
                    name: prod.name,
                    quantity: 1,
                    narration: '',
                    designs: (prod.designs || []).map(d => ({
                        id: d.id,
                        design_title: d.design_title,
                        image_url: d.image_url || '/placeholder.jpg'
                    })),
                    selectedDesignIds: [],
                    custom_design_title: '',
                    measurements: (prod.measurements || []).map(m => ({
                        id: m.id,
                        name: m.name,
                        pivot: { value: '' }
                    })),
                    isCollapsed: false,
                    duplicate: this.items.some(i => i.product_id == prod.id),
                    customDesignFiles: []
                });
                this.selectedProduct = '';
            },

            removeItem(index) {
                this.items.splice(index, 1);
            },

            handleCustomDesignUpload(itemIndex, event) {
                const newFiles = Array.from(event.target.files);
                newFiles.forEach(file => {
                    if (!this.items[itemIndex].customDesignFiles.some(f => f.name === file.name && f.size === file.size)) {
                        this.items[itemIndex].customDesignFiles.push(file);
                    }
                });
                event.target.value = null;
            },

            removeCustomDesign(itemIndex, fileIndex) {
                this.items[itemIndex].customDesignFiles.splice(fileIndex, 1);
            },

            openCamera(itemIndex) {
                if (this.videoStream) {
                    this.videoStream.getTracks().forEach(track => track.stop());
                }
                this.currentItemIndexForCamera = itemIndex;
                this.showCameraModal = true;
                this.capturedImage = null;
                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
                    .then(stream => {
                        this.videoStream = stream;
                        this.$refs.videoElement.srcObject = stream;
                    })
                    .catch(err => {
                        console.error("Camera error:", err);
                        this.closeCamera();
                    });
            },

            captureImage() {
                const video = this.$refs.videoElement;
                const canvas = this.$refs.canvasElement;
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                this.capturedImage = canvas.toDataURL('image/png');
            },

            attachCapturedImage() {
                if (!this.capturedImage) return;
                fetch(this.capturedImage)
                    .then(res => res.blob())
                    .then(blob => {
                        const file = new File([blob], `camera-${Date.now()}.png`, { type: "image/png" });
                        this.items[this.currentItemIndexForCamera].customDesignFiles.push(file);
                        this.closeCamera();
                    });
            },

            closeCamera() {
                if (this.videoStream) {
                    this.videoStream.getTracks().forEach(track => track.stop());
                }
                this.showCameraModal = false;
                this.capturedImage = null;
                this.videoStream = null;
            },

            async submitForm() {
                if (this.items.length === 0) {
                    alert('Please add at least one item.');
                    return;
                }
                this.isLoading = true;
                const formData = new FormData(this.$refs.orderForm);

                this.items.forEach((item, itemIndex) => {
                    if (item.customDesignFiles.length > 0) {
                        item.customDesignFiles.forEach(file => {
                            formData.append(`items[${itemIndex}][custom_design_images][]`, file);
                        });
                    }
                });

                try {
                    const response = await fetch(this.$refs.orderForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: formData
                    });
                    if (response.ok) {
                        window.location.href = response.url;
                    } else {
                        const errorData = await response.json();
                        alert('Failed: ' + (errorData.message || 'Please check your inputs.'));
                    }
                } catch (error) {
                    alert('Network error. Please try again.');
                } finally {
                    this.isLoading = false;
                }
            },

            applyAiMeasurements(measurements) {
                if (!measurements || Object.keys(measurements).length === 0) {
                    alert('No measurements available in this analysis.');
                    return;
                }

                if (this.items.length === 0) {
                    alert('Please add at least one item first before applying measurements.');
                    return;
                }

                const measurementKeys = Object.keys(measurements);

                this.items.forEach(item => {
                    item.measurements.forEach(meas => {
                        const key = meas.name.toLowerCase().replace(/\s+/g, '_');
                        const matchKey = measurementKeys.find(mk => mk.toLowerCase() === key);
                        if (matchKey !== undefined && measurements[matchKey] !== null) {
                            meas.value = measurements[matchKey];
                        }
                    });
                });

                alert('AI measurements applied to all items.');
            }
        };
    };

    document.addEventListener('alpine:init', () => {
        Alpine.data('customerOrderForm', window.customerOrderForm);
    });
    </script>
    @endpush
</div>

<style>
    .border-dashed { border-style: dashed !important; }
    .thumb-wrapper img { transition: transform 0.2s ease; }
    .thumb-wrapper:hover img { transform: scale(1.05); }
</style>
@endsection

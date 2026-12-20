{{-- Product Selector --}}
<div class="mb-4 row align-items-end g-2">
    <div class="col-12 col-md-8">
        <div class="input-group">
            <span class="input-group-text text-white bg-dark">Select Product</span>
            <select x-model="selectedProduct" class="form-select border-danger shadow-sm">
                <option value="">-- Choose an item --</option>
                <template x-for="prod in products" :key="prod.id">
                    <option :value="prod.id" x-text="prod.name"></option>
                </template>
            </select>
            <span x-show="!isEdit && !customerJustChanged" class="input-group-text text-light bg-danger cursor-pointer"
                @click="showItemModal = true">
                <i class="fa fa-circle-plus"></i>
            </span>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <button type="button" class="btn btn-danger w-100 fw-semibold mt-2 mt-md-0" :disabled="!selectedProduct"
            @click="addItem()">
            <i class="fa fa-circle-plus me-1"></i> Add Item
        </button>
    </div>
</div>

{{-- Items --}}
<div id="itemsContainer">
    <template x-for="(item, idx) in items" :key="item.uid">
        <div class="card mb-4" :class="{ 'border-primary': item.duplicate, 'border-secondary': !item.duplicate }"
            :data-product-id="item.id">

            <div class="card-header d-flex justify-content-between align-items-center bg-dark text-white">
                <div>
                    <strong x-text="item.name"></strong>
                    <span class="badge bg-danger ms-2" x-show="item.duplicate">Duplicate</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-light" @click="item.isCollapsed = !item.isCollapsed"
                        type="button">
                        <span x-text="item.isCollapsed ? 'Show' : 'Hide'"></span>
                    </button>
                    <button type="button" class="btn-close btn-close-white" @click="removeItem(idx)"></button>
                </div>
            </div>
            <div class="card-body px-2 px-md-4" x-show="!item.isCollapsed" x-collapse>

                <div x-transition.opacity.duration.400ms>
                    {{-- <pre x-text="JSON.stringify(items, null, 2)"></pre> --}}
                    <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.product_id">

                    {{-- Measurements --}}
                    <div class="mb-3">
                        <label class="form-label">Measurements</label>
                        <div class="row">
                            <template x-for="(meas, mi) in item.measurements" :key="item.uid + '-' + meas.id">

                                <div class="col-12 col-sm-6 col-md-3 mb-2">
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark text-light" x-text="meas.name"></span>
                                        <input type="hidden" :name="`items[${idx}][measurements][${mi}][id]`"
                                            :value="meas.id">
                                        <input type="text" class="form-control"
                                            :name="`items[${idx}][measurements][${mi}][value]`"
                                            :placeholder="`e.g. 34 for ${meas.name}`"
                                            x-model="meas.pivot ? meas.pivot.value : meas.value"> {{-- Updated x-model for existing values --}}
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Design Selection --}}
                    {{-- Design Selection --}}
                    <div class="mb-3">
                        <label class="form-label">Select Designs</label>

                        <div class="scroll-zone">
                            <template x-for="design in item.designs" :key="design.id">
                                <div class="thumb-wrapper position-relative border rounded p-2" x-data="{ showPreview: false, previewX: 0, previewY: 0 }"
                                    @mouseenter="showPreview = true" @mouseleave="showPreview = false"
                                    @mousemove="
  previewX = $event.clientX + 20;
  previewY = $event.clientY + 20;
"
                                    style="cursor: pointer;"
                                    :class="{ 'border-danger border-2': item.selectedDesignIds.includes(design.id) }"
                                    @click="
                    if (item.selectedDesignIds.includes(design.id)) {
                        item.selectedDesignIds = item.selectedDesignIds.filter(d => d !== design.id)
                    } else {
                        item.selectedDesignIds.push(design.id)
                    }
                ">

                                    <input type="checkbox" :id="`checkbox_${design.id}`"
                                        :ref="`checkbox_${design.id}`" :value="design.id"
                                        x-model="item.selectedDesignIds" :name="`items[${idx}][design_ids][]`"
                                        class="form-check-input position-absolute top-0 end-0 m-1">

                                    <img :src="design.image_url" class="img-fluid mb-1 thumb"
                                        :alt="design.design_title" loading="lazy" data-bs-toggle="modal"
                                        :data-bs-target="`#designModal_${design.id}`">

                                    <img :src="design.image_url" class="thumb-preview" :alt="design.design_title"
                                        x-show="showPreview" x-transition.opacity.duration.150ms
                                        :style="`top:${previewY}px; left:${previewX}px; opacity:${showPreview ? 1 : 0}`">

                                    {{-- > --}}
                                    <div class="text-center small mt-1" x-text="design.design_title"></div>

                                    {{-- Modal for full-size image --}}
                                    <div class="modal fade" :id="`designModal_${design.id}`" tabindex="-1"
                                        role="dialog" aria-modal="true"
                                        aria-labelledby="designModalLabel_${design.id}">
                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                            <div class="modal-content bg-transparent">
                                                <div class="modal-body text-center">
                                                    <img :src="design.image_url" class="img-fluid rounded"
                                                        :alt="design.design_title" style="max-width: 480px">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    {{-- Custom Design Upload --}}
                    <div class="row">
                        <div class="col-12 col-md-8 mb-3">
                            <label class="form-label">Custom Design</label>

                            {{-- SINGLE, consolidated file input. It is hidden and will be triggered by the button. --}}
                            <input type="file" :id="`custom_design_input_${idx}`"
                                :name="`items[${idx}][custom_design_images][]`" class="d-none" multiple
                                accept="image/*" @change="handleCustomDesignUpload(idx, $event)">

                            {{-- New Button Group --}}
                            <div class="d-flex gap-2">
                                {{-- This button now correctly finds the input by its ID and clicks it --}}
                                <button type="button" class="btn btn-outline-danger"
                                    @click="document.getElementById(`custom_design_input_${idx}`).click()">
                                    <i class="fa-solid fa-upload me-2"></i> Upload File
                                </button>
                                <button type="button" class="btn btn-outline-secondary" @click="openCamera(idx)">
                                    <i class="fa-solid fa-camera me-2"></i> Open Camera
                                </button>
                            </div>

                            {{-- Display for selected file names (no changes needed here) --}}
                            <template x-if="item.customDesignFiles && item.customDesignFiles.length > 0">
                                <div class="mt-2">
                                    <p class="mb-1 small text-muted">Selected file(s):</p>
                                    <ul class="list-unstyled mb-0">
                                        <template x-for="(file, fileIdx) in item.customDesignFiles"
                                            :key="file.name + fileIdx">
                                            <li class="d-flex align-items-center justify-content-between">
                                                <span class="small" x-text="file.name"></span>
                                                <button type="button" class="btn btn-sm btn-close"
                                                    @click="removeCustomDesign(idx, fileIdx)"></button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>
<template x-if="isEdit && item.existing_custom_designs && item.existing_custom_designs.length > 0">
    <div class="mt-2">
        <p class="mb-1 small text-muted">Previously uploaded image(s):</p>
        <div class="d-flex flex-wrap gap-2">
            
            <template x-for="design in item.existing_custom_designs" :key="design.id">
                <div class="position-relative">
                    <a :href="design.url" target="_blank">
                        <img :src="design.url" class="img-thumbnail" style="height: 75px; width: 75px; object-fit: cover;" alt="Custom Design">
                    </a>

                    <input type="hidden" :name="`items[${idx}][design_ids][]`" :value="design.id">
                </div>
            </template>

        </div>
    </div>
</template>
                            {{-- The rest of your code for existing images, etc. --}}
                        </div>
                        <div class="col-12 col-md-4 mb-3">
                            <label class="form-label d-none d-md-block">&nbsp;</label> {{-- Spacer for alignment --}}
                            <div class="input-group">
                                <span class="input-group-text text-danger bg-dark">Design Name</span>
                                <input type="text" x-model="item.custom_design_title"
                                    :name="`items[${idx}][custom_design_title]`" class="form-control border-danger"
                                    placeholder="e.g. My Sketch">
                            </div>
                        </div>
                    </div>
                    {{-- Narration for Each Item (New Field) --}}
                    <div class="mb-3">
                        <label :for="`item-narration-${idx}`" class="form-label">Item Narration/Notes</label>
                        <textarea :id="`item-narration-${idx}`" x-model="item.narration" {{-- Bind with x-model --}}
                            :name="`items[${idx}][narration]`" class="form-control" rows="2"
                            placeholder="Add special instructions or notes for this item (e.g., 'Extra stitching', 'Specific color code')"></textarea>
                    </div>

                    {{-- Rate & Quantity --}}
                    <div class="row">
                        <div class="col-6 col-md-4 mb-2">
                            <div class="input-group">
                                <span class="input-group-text text-danger bg-dark">Std. Rate</span>
                                <input type="number" :name="`items[${idx}][rate]`" x-model="item.rate"
                                    class="form-control border-danger" step="0.01">
                            </div>
                        </div>
                        <div class="col-6 col-md-4 mb-2">
                            <div class="input-group">
                                <span class="input-group-text text-danger bg-dark">Quantity</span>
                                <input type="number" :name="`items[${idx}][quantity]`" x-model="item.quantity"
                                    class="form-control border-danger">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

{{-- camera modal --}}
<div 
    class="modal fade" 
    :class="{ 'show d-block': showCameraModal }" 
    x-show="showCameraModal" 
    tabindex="-1"
    @keydown.escape.window="closeCamera()" 
    style="display: none; background: rgba(0,0,0,0.8); z-index: 1060;"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-primary shadow-lg">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-primary"><i class="fa-solid fa-camera me-2"></i>Live Camera</h5>
                <button type="button" class="btn-close btn-close-white" @click="closeCamera()"></button>
            </div>
            <div class="modal-body p-0">
                {{-- Video Feed and Captured Image Preview --}}
                <div class="position-relative bg-black" style="min-height: 300px;">
                    <video x-ref="videoElement" autoplay playsinline class="w-100 h-100"
                        :class="{ 'd-none': capturedImage }"></video>
                    <canvas x-ref="canvasElement" class="d-none"></canvas>
                    <template x-if="capturedImage">
                        <div class="text-center p-3">
                            <img :src="capturedImage" class="img-fluid rounded border border-primary shadow" alt="Captured Photo">
                            <p class="mt-2 text-primary fw-bold">Photo Captured</p>
                        </div>
                    </template>
                </div>
            </div>
            <div class="modal-footer border-secondary justify-content-center">
                <button type="button" class="btn btn-outline-light" @click="closeCamera()">
                    <i class="fa-solid fa-times me-2"></i> Close
                </button>
                <template x-if="!capturedImage">
                    <button type="button" class="btn btn-danger" @click="captureImage()">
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


{{-- Responsive Enhancements --}}
<style>
    /* Thumbnail styling */
    .thumb {
        height: 100px;
        object-fit: cover;
        border-radius: 6px;
        transition: ease-in-out 0.3s;
        /* width: 100%; */
    }

    /* Optional hover zoom for devices with hover capability */
    @media (hover: hover) {
        .thumb:hover {
            /* transform: scale(1.05); */
        }
    }

    /* Floating preview (desktop only) */
    .thumb-preview {
        position: fixed;
        z-index: 9999;
        width: 20vw;
        border-radius: 8px;
        box-shadow: 0 0 12px rgba(0, 0, 0, 0.4);
        border: 2px solid #ffc107;
        pointer-events: none;

        transition: opacity 0.2s ease-in-out;
    }


    @media (max-width: 480px) {
        .thumb-preview {
            display: none !important;
            /* hide on mobile */
        }
    }

    /* Scroll container */
    .scroll-zone {
        display: flex;
        flex-wrap: wrap;
        /* default desktop behaviour */
        gap: 0.5rem;
        -webkit-overflow-scrolling: touch;
        /* smooth iOS scroll */
        scrollbar-width: thin;
        /* Firefox */
    }

    .scroll-zone::-webkit-scrollbar {
        height: 6px;
    }

    /* Thumbnail wrapper */
    .thumb-wrapper {
        flex: 0 0 auto;
        /* prevent shrinking */
        min-width: 100px;
        /* desktop default */
    }

    /* Mobile adjustments */


    /* Error highlight */
    .highlight-on-error {
        border: 2px solid red;
        box-shadow: 0 0 8px rgba(255, 0, 0, 0.6);
        color: red;
    }
</style>

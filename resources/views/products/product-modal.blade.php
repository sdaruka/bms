@section('title', 'Add Product')

{{-- Modal Backdrop --}}
{{-- Add Product Modal --}}
<div 
    class="modal fade" 
    :class="{ 'show d-block': showItemModal }" 
    x-show="showItemModal" 
    tabindex="-1"
    @keydown.escape.window="showItemModal = false"
    style="display: none; background: rgba(0,0,0,0.6); z-index:1050;"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg rounded-4">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa fa-box me-2"></i> Add New Product</h5>
                <button type="button" class="btn-close btn-close-white" @click="showItemModal = false"></button>
            </div>
            
            <div class="modal-body p-4">
                <!-- Error Message -->
                <template x-if="productErrorMessage">
                    <div class="alert alert-danger py-2 px-3 small mb-3">
                        <div class="fw-bold" x-text="productErrorMessage"></div>
                        <ul class="mb-0 mt-1" x-show="Object.keys(productErrors).length > 0">
                            <template x-for="(errors, field) in productErrors" :key="field">
                                <template x-for="error in errors" :key="error">
                                    <li x-text="error"></li>
                                </template>
                            </template>
                        </ul>
                    </div>
                </template>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Product Name <span class="text-danger">*</span></label>
                        <input type="text" x-model="newProduct.name" class="form-control" placeholder="e.g. Summer Kurti">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Standard Rate (₹) <span class="text-danger">*</span></label>
                        <input type="number" x-model="newProduct.rate" class="form-control" placeholder="e.g. 500">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Description</label>
                        <textarea x-model="newProduct.description" class="form-control" rows="2" placeholder="Tell us more about this product..."></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Effective Date</label>
                        <input type="date" x-model="newProduct.effective_date" class="form-control no-flatpickr">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold d-block mb-2">Required Measurements</label>
                        <div class="row g-2 p-2 bg-light rounded border">
                            <template x-for="m in measurements" :key="m.id">
                                <div class="col-6 col-md-3"> 
                                    <div class="form-check">
                                        <input type="checkbox" :id="`m-${m.id}`" :value="m.id" x-model="newProduct.measurement_ids" class="form-check-input">
                                        <label class="form-check-label small" :for="`m-${m.id}`" x-text="m.name"></label>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold" for="product-images">Upload Product Images</label>
                        <input type="file" id="product-images" @change="newProduct.images = $event.target.files" multiple accept="image/*" class="form-control">
                        <div class="form-text">You can select multiple photos to showcase different angles.</div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" @click="showItemModal = false">
                    <i class="fa fa-times me-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-primary" @click="createProduct()">
                    <i class="fa fa-check me-1"></i> Save Product
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Basic animation for modal entry */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Optional: Add a media query for very small screens if needed, 
   though Bootstrap's col- classes handle most responsiveness. */
@media (max-width: 576px) { /* Bootstrap's 'sm' breakpoint */
    .modal-content {
        padding: 1rem; /* Reduce padding on very small screens */
    }
}
</style>
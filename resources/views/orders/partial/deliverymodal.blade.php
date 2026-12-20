<div x-data="deliveryModal()" x-init="init()" x-cloak @keydown.escape.window="close()">

    <!-- ✅ Toast Notification -->
    <template x-if="showToast">
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1055">
            <div class="toast align-items-center text-white bg-success border-0 show">
                <div class="d-flex">
                    <div class="toast-body" x-text="toastMessage"></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" @click="showToast = false"></button>
                </div>
            </div>
        </div>
    </template>

    <!-- ✅ Modal -->
    <template x-if="show">
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Mark Order as Delivered</h5>
                        <button type="button" class="btn-close btn-close-white" @click="close()"></button>
                    </div>

                    <div class="modal-body">
                        <!-- ✅ Order Summary -->
                        <div class="mb-4 p-3 bg-light rounded border">
                            <h6 class="fw-bold mb-3">Order Summary</h6>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Total Amount:</span>
                                <span class="fw-bold">₹<span x-text="formatCurrency(selectedOrder?.total_amount)"></span></span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Already Received:</span>
                                <span class="text-success">₹<span x-text="formatCurrency(selectedOrder?.received)"></span></span>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                <span class="fw-bold">Balance Due:</span>
                                <span class="fw-bold text-danger">₹<span x-text="formatCurrency((selectedOrder?.total_amount || 0) - (selectedOrder?.received || 0))"></span></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Amount Paid Now (₹)</label>
                            <input type="number" step="0.01" class="form-control form-control-lg" x-model="amountPaid" :placeholder="(selectedOrder?.total_amount || 0) - (selectedOrder?.received || 0)">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Additional Discount (₹)</label>
                            <input type="number" step="0.01" class="form-control" x-model="additionalDiscount" placeholder="0.00">
                        </div>

                        <div class="d-grid gap-2">
                            <button class="btn btn-success btn-lg" @click="markFullyDelivered()" :disabled="loading">
                                <span x-show="loading" class="spinner-border spinner-border-sm me-2"></span>
                                Mark Fully Delivered & Record Payment
                            </button>
                            <button class="btn btn-outline-secondary" @click="loadItems()" :disabled="loading">Partial Delivery</button>
                        </div>

                        <!-- ✅ Summary for Partial -->
                        <template x-if="items.length">
                            <div class="mt-4">
                                <p class="text-muted mb-2">
                                    <span x-text="items.filter(i => i.is_delivered || deliveredItems.includes(i.id)).length"></span>
                                    of
                                    <span x-text="items.length"></span>
                                    items delivered
                                </p>
                                <form @submit.prevent="submitPartialDelivery">
                                    <template x-for="item in items" :key="item.id">
                                        <div class="mb-2">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    :id="`item-${item.id}`"
                                                    :value="item.id"
                                                    x-model="deliveredItems"
                                                    :disabled="item.is_delivered == true"
                                                >
                                                <label
                                                    class="form-check-label"
                                                    :for="`item-${item.id}`"
                                                    x-text="item.name"
                                                ></label>
                                            </div>
                                        </div>
                                    </template>
                                    <button type="submit" class="btn btn-primary mt-2 w-100" :disabled="loading">Submit Partial Delivery</button>
                                </form>
                            </div>
                        </template>
                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-link text-muted" @click="close()">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
{{-- Approve/Reject Modal for Pending Approval Orders --}}
<div class="modal fade" id="approveRejectModal" tabindex="-1" aria-labelledby="approveRejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="approveRejectModalLabel">
                    <i class="fa-solid fa-clipboard-check me-2"></i>
                    Review Order #<span id="ar-order-number"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Order Summary --}}
                <div id="ar-order-details" class="mb-3">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Customer:</strong> <span id="ar-customer-name"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Submitted:</strong> <span id="ar-order-date"></span>
                        </div>
                    </div>
                    <div id="ar-items-container" class="mb-3"></div>
                </div>

                <hr>

                {{-- Pricing Section (Admin fills in) --}}
                <h6 class="fw-bold mb-3"><i class="fa-solid fa-indian-rupee-sign me-1"></i> Set Pricing</h6>
                <div id="ar-item-rates" class="mb-3"></div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small">Design Charge</label>
                        <input type="number" id="ar-design-charge" class="form-control" value="0" min="0" step="0.01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Discount</label>
                        <input type="number" id="ar-discount" class="form-control" value="0" min="0" step="0.01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Received</label>
                        <input type="number" id="ar-received" class="form-control" value="0" min="0" step="0.01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Total</label>
                        <input type="text" id="ar-total" class="form-control fw-bold" readonly>
                    </div>
                </div>

                <hr>

                {{-- Rejection Reason --}}
                <div id="ar-reject-section" style="display: none;">
                    <label class="form-label fw-bold text-danger"><i class="fa fa-ban me-1"></i> Rejection Reason</label>
                    <textarea id="ar-rejection-reason" class="form-control border-danger" rows="3"
                        placeholder="Explain why this order is being rejected..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="ar-reject-toggle-btn" onclick="toggleRejectSection()">
                    <i class="fa fa-ban me-1"></i> Reject
                </button>
                <button type="button" class="btn btn-danger d-none" id="ar-reject-confirm-btn" onclick="confirmReject()">
                    <i class="fa fa-ban me-1"></i> Confirm Rejection
                </button>
                <button type="button" class="btn btn-success" id="ar-approve-btn" onclick="confirmApprove()">
                    <i class="fa fa-check me-1"></i> Approve Order
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentApproveRejectOrderId = null;
let currentApproveRejectOrder = null;

function openApproveRejectModal(order) {
    currentApproveRejectOrderId = order.id;
    currentApproveRejectOrder = order;

    document.getElementById('ar-order-number').textContent = order.order_number;
    document.getElementById('ar-customer-name').textContent = order.user?.name || 'Unknown';
    document.getElementById('ar-order-date').textContent = order.order_date || '';

    // Items summary
    const itemsContainer = document.getElementById('ar-items-container');
    const ratesContainer = document.getElementById('ar-item-rates');
    itemsContainer.innerHTML = '';
    ratesContainer.innerHTML = '';

    if (order.items && order.items.length > 0) {
        order.items.forEach(item => {
            const productName = item.product ? item.product.name : 'Unknown Product';
            itemsContainer.innerHTML += `
                <div class="d-flex justify-content-between align-items-center border-bottom py-1">
                    <span>${productName} × ${item.quantity}</span>
                    <span class="text-muted small">${item.narration || ''}</span>
                </div>`;

            ratesContainer.innerHTML += `
                <div class="input-group mb-2">
                    <span class="input-group-text bg-dark text-white">${productName} (×${item.quantity})</span>
                    <input type="number" class="form-control ar-item-rate" data-item-id="${item.id}" data-qty="${item.quantity}"
                        value="0" min="0" step="0.01" placeholder="Rate per unit" onchange="recalculateTotal()">
                </div>`;
        });
    }

    // Reset
    document.getElementById('ar-design-charge').value = 0;
    document.getElementById('ar-discount').value = 0;
    document.getElementById('ar-received').value = 0;
    document.getElementById('ar-total').value = '0.00';
    document.getElementById('ar-rejection-reason').value = '';
    document.getElementById('ar-reject-section').style.display = 'none';
    document.getElementById('ar-reject-toggle-btn').classList.remove('d-none');
    document.getElementById('ar-reject-confirm-btn').classList.add('d-none');
    document.getElementById('ar-approve-btn').classList.remove('d-none');

    // Add change listeners
    document.getElementById('ar-design-charge').onchange = recalculateTotal;
    document.getElementById('ar-discount').onchange = recalculateTotal;

    const modal = new bootstrap.Modal(document.getElementById('approveRejectModal'));
    modal.show();
}

function recalculateTotal() {
    let subtotal = 0;
    document.querySelectorAll('.ar-item-rate').forEach(input => {
        const rate = parseFloat(input.value) || 0;
        const qty = parseInt(input.dataset.qty) || 1;
        subtotal += rate * qty;
    });
    const designCharge = parseFloat(document.getElementById('ar-design-charge').value) || 0;
    const discount = parseFloat(document.getElementById('ar-discount').value) || 0;
    const total = Math.max(0, subtotal + designCharge - discount);
    document.getElementById('ar-total').value = total.toFixed(2);
}

function toggleRejectSection() {
    document.getElementById('ar-reject-section').style.display = 'block';
    document.getElementById('ar-reject-toggle-btn').classList.add('d-none');
    document.getElementById('ar-reject-confirm-btn').classList.remove('d-none');
    document.getElementById('ar-approve-btn').classList.add('d-none');
}

async function confirmApprove() {
    const btn = document.getElementById('ar-approve-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Approving...';

    const itemRates = {};
    document.querySelectorAll('.ar-item-rate').forEach(input => {
        itemRates[input.dataset.itemId] = parseFloat(input.value) || 0;
    });

    try {
        const response = await fetch(`${window.APP_URL}/orders/${currentApproveRejectOrderId}/approve`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                item_rates: itemRates,
                total_amount: parseFloat(document.getElementById('ar-total').value) || 0,
                design_charge: parseFloat(document.getElementById('ar-design-charge').value) || 0,
                discount: parseFloat(document.getElementById('ar-discount').value) || 0,
                received: parseFloat(document.getElementById('ar-received').value) || 0
            })
        });

        const data = await response.json();
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('approveRejectModal')).hide();
            location.reload();
        } else {
            alert(data.message || 'Approval failed.');
        }
    } catch (err) {
        alert('Error: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-check me-1"></i> Approve Order';
    }
}

async function confirmReject() {
    const reason = document.getElementById('ar-rejection-reason').value.trim();
    if (!reason) {
        alert('Please provide a rejection reason.');
        return;
    }

    const btn = document.getElementById('ar-reject-confirm-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Rejecting...';

    try {
        const response = await fetch(`${window.APP_URL}/orders/${currentApproveRejectOrderId}/reject`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ rejection_reason: reason })
        });

        const data = await response.json();
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('approveRejectModal')).hide();
            location.reload();
        } else {
            alert(data.message || 'Rejection failed.');
        }
    } catch (err) {
        alert('Error: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-ban me-1"></i> Confirm Rejection';
    }
}
</script>

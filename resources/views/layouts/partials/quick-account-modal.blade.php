<!-- Quick Create Account Modal -->
<div class="modal fade" id="quickAccountModal" tabindex="-1" aria-labelledby="quickAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="quickAccountModalLabel"><i class="fas fa-user-plus me-2"></i>Quick Create Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickAccountForm">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold">Account Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g., Office Rent">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Parent Account</label>
                            <select name="parent_id" id="quickParentAccount" class="form-select">
                                <option value="">Select Parent Account</option>
                                @if(isset($groupAccounts))
                                    @foreach ($groupAccounts as $account)
                                        <option value="{{ $account->id }}" data-type="{{ $account->type }}">{{ $account->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Account Type <span class="text-danger">*</span></label>
                            <select name="type" id="quickAccountType" class="form-select" required>
                                <option value="asset">Asset</option>
                                <option value="liability">Liability</option>
                                <option value="equity">Equity</option>
                                <option value="income">Income</option>
                                <option value="expense">Expense</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-none">
                            <label class="form-label fw-bold">Account Code</label>
                            <input type="text" name="code" class="form-control" placeholder="Auto-generated if empty">
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_group" id="quickIsGroup">
                                <label class="form-check-label fw-bold" for="quickIsGroup">
                                    Is Group?
                                </label>
                            </div>
                        </div>
                        
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveQuickAccount">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const quickAccountForm = document.getElementById('quickAccountForm');
    const saveBtn = document.getElementById('saveQuickAccount');
    const parentAccountSelect = document.getElementById('quickParentAccount');
    const accountTypeSelect = document.getElementById('quickAccountType');
    
    // Auto-select account type based on parent account
    if (parentAccountSelect && accountTypeSelect) {
        parentAccountSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const parentType = selectedOption.getAttribute('data-type');
            
            if (parentType) {
                // Set the type to match parent's type
                accountTypeSelect.value = parentType;
                // Optionally disable the type dropdown when parent is selected
                 accountTypeSelect.disabled = true;
            } else {
                // Re-enable if no parent selected
                 accountTypeSelect.disabled = false;
            }
        });
    }
    
    quickAccountForm.addEventListener('submit', function(e) {
        e.preventDefault();
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

        const formData = new FormData(this);

        fetch('{{ route("financial.accounts.store") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Success! Close modal and reset form
                const modal = bootstrap.Modal.getInstance(document.getElementById('quickAccountModal'));
                modal.hide();
                quickAccountForm.reset();
                
                // Show success message (optional)
                alert('Account created successfully!');
                
                // If we are on a transaction page, we might want to refresh the account dropdowns
                if (window.location.href.includes('receipts/create') || window.location.href.includes('payments/create')) {
                    window.location.reload(); // Simplest way to refresh all dropdowns
                }
            } else {
                alert('Error: ' + (data.message || 'Something went wrong'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while saving the account.');
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = 'Save Account';
        });
    });

    // Shortcut Keys
    document.addEventListener('keydown', function(e) {
        // Alt+R -> Receipt
        if (e.altKey && e.key.toLowerCase() === 'r') {
            e.preventDefault();
            window.location.href = '{{ route("financial.receipts.create") }}';
        }
        // Alt+P -> Payment
        if (e.altKey && e.key.toLowerCase() === 'p') {
            e.preventDefault();
            window.location.href = '{{ route("financial.payments.create") }}';
        }
        // Alt+J -> Journal
        if (e.altKey && e.key.toLowerCase() === 'j') {
            e.preventDefault();
            window.location.href = '{{ route("financial.journal_entries.create") }}';
        }
        // Alt+A or Ctrl+C -> Quick Account Modal
        if ((e.altKey && e.key.toLowerCase() === 'a') || (e.ctrlKey && e.key.toLowerCase() === 'c')) {
            // Only trigger Ctrl+C if no text is selected (to avoid breaking copy)
            if (e.ctrlKey && window.getSelection().toString() !== '') return;
            
            e.preventDefault();
            const modalElement = document.getElementById('quickAccountModal');
            if (modalElement) {
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            }
        }
        // Alt+N -> Quick Product (dispatches event for pages with product modal)
        if (e.altKey && e.key.toLowerCase() === 'n') {
            e.preventDefault();
            window.dispatchEvent(new CustomEvent('open-product-modal'));
        }
    });
});
</script>

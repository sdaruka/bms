<?php

namespace App\Traits;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\Customer;

trait HasFinancialBalance
{
    /**
     * Get the comprehensive net balance for the user.
     * Positive = Receivable (Customer owes us)
     * Negative = Payable (We owe Staff/Artisan)
     */
    public function getNetBalanceAttribute()
    {
        // 1. Order Activities (Debits: Billed + Design, Credits: Discount)
        $orderDebits = $this->orders->sum(fn($o) => $o->total_amount + $o->discount);
        $orderCredits = $this->orders->sum('discount');

        // 2. Customer-linked Transactions (Debits: Refunds, Credits: Payments)
        $customerTransactions = $this->customerTransactions;
        $custDebits = $customerTransactions->where('type', 'debit')->sum('amount');
        $custCredits = $customerTransactions->where('type', 'credit')->sum('amount');

        // 3. Staff-specific Transactions (Debits: Advances/Payments to Staff, Credits: Repayments/Work done)
        $staffTransactions = $this->transactions->whereNull('customer_id');
        $staffDebits = $staffTransactions->where('type', 'debit')->sum('amount');
        $staffCredits = $staffTransactions->where('type', 'credit')->sum('amount');

        $totalDebits = $orderDebits + $custDebits + $staffDebits;
        $totalCredits = $orderCredits + $custCredits + $staffCredits;

        return $totalDebits - $totalCredits;
    }

    /**
     * Get total paid by the user (as customer) or received by the user (as staff)
     */
    public function getTotalReceivedAttribute()
    {
        $custCredits = $this->customerTransactions->where('type', 'credit')->sum('amount');
        $staffCredits = $this->transactions->whereNull('customer_id')->where('type', 'credit')->sum('amount');
        return $custCredits + $staffCredits;
    }

    /**
     * Get total billed to the user (as customer) or paid to the user (as staff)
     */
    public function getTotalPaidAttribute()
    {
        $orderDebits = $this->orders->sum(fn($o) => $o->total_amount + $o->discount);
        $custDebits = $this->customerTransactions->where('type', 'debit')->sum('amount');
        $staffDebits = $this->transactions->whereNull('customer_id')->where('type', 'debit')->sum('amount');
        return $orderDebits + $custDebits + $staffDebits;
    }
}

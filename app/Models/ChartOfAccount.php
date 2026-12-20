<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChartOfAccount extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'type',
        'parent_id',
        'is_group',
        'description',
        'is_system',
    ];

    public function parent()
    {
        return $this->belongsTo(ChartOfAccount::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(ChartOfAccount::class, 'parent_id');
    }

    public function journalEntryItems()
    {
        return $this->hasMany(JournalEntryItem::class, 'account_id');
    }

    /**
     * Get the balance of the account.
     */
    public function getBalanceAttribute()
    {
        // 🟢 DYNAMIC CALCULATION FOR RECEIVABLES
        if ($this->name === 'Accounts Receivable') {
            return \App\Models\User::whereHas('customer')
                ->get()
                ->sum('net_balance');
        }

        // 🟢 DYNAMIC CALCULATION FOR PAYABLES
        if ($this->name === 'Accounts Payable') {
            return \App\Models\User::whereIn('role', ['staff', 'artisan', 'tailor'])
                ->get()
                ->sum(function ($user) {
                    $net = $user->net_balance;
                    // If net is negative, it means we owe money to staff (Payable)
                    return $net < 0 ? abs($net) : 0;
                });
        }

        $debits = $this->journalEntryItems()->sum('debit');
        $credits = $this->journalEntryItems()->sum('credit');

        // Assets and Expenses increase with Debit
        if (in_array($this->type, ['asset', 'expense'])) {
            return $debits - $credits;
        }

        // Liabilities, Equity, and Income increase with Credit
        return $credits - $debits;
    }
}

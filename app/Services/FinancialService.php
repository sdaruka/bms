<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

class FinancialService
{
    /**
     * Initialize default Chart of Accounts for a company.
     */
    public function initializeDefaultAccounts(Company $company)
    {
        return DB::transaction(function () use ($company) {
            $accounts = [
                // Assets
                ['name' => 'Cash on Hand', 'code' => '1000', 'type' => 'asset', 'is_system' => true],
                ['name' => 'Bank Account', 'code' => '1100', 'type' => 'asset', 'is_system' => true],
                ['name' => 'Accounts Receivable', 'code' => '1200', 'type' => 'asset', 'is_system' => true],
                
                // Liabilities
                ['name' => 'Accounts Payable', 'code' => '2000', 'type' => 'liability', 'is_system' => true],
                
                // Equity
                ['name' => 'Owner Equity', 'code' => '3000', 'type' => 'equity', 'is_system' => true],
                
                // Income
                ['name' => 'Sales Revenue', 'code' => '4000', 'type' => 'income', 'is_system' => true],
                ['name' => 'Service Income', 'code' => '4100', 'type' => 'income', 'is_system' => true],
                
                // Expenses
                ['name' => 'Salary Expense', 'code' => '5000', 'type' => 'expense', 'is_system' => true],
                ['name' => 'Rent Expense', 'code' => '5100', 'type' => 'expense', 'is_system' => true],
                ['name' => 'Utility Expense', 'code' => '5200', 'type' => 'expense', 'is_system' => true],
                ['name' => 'Material Cost', 'code' => '5300', 'type' => 'expense', 'is_system' => true],
            ];

            foreach ($accounts as $accountData) {
                ChartOfAccount::create(array_merge($accountData, [
                    'company_id' => $company->id,
                ]));
            }
        });
    }
}

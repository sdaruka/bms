<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Company;
use App\Services\FinancialService;

class InitializeAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $financialService = app(FinancialService::class);
        $companies = Company::all();

        foreach ($companies as $company) {
            $this->command->info("Checking accounts for: {$company->name}");
            
            // This service method creates missing accounts
            $financialService->initializeDefaultAccounts($company);
        }

        $this->command->info("Initialization complete!");
    }
}

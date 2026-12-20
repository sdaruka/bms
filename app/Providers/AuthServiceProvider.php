<?php

namespace App\Providers;

// Make sure to import the classes
use App\Models\AiModelTest;
use App\Models\AiMeasurementAnalysis;
use App\Models\CustomerCommunication;
use App\Models\User;
use App\Policies\AiMeasurementAnalysisPolicy;
use App\Policies\AiModelTestPolicy;
use App\Policies\CustomerCommunicationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate; // If you plan to use Gates directly

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy', // Example or other existing policies
        AiModelTest::class => AiModelTestPolicy::class,
        AiMeasurementAnalysis::class => AiMeasurementAnalysisPolicy::class,
        CustomerCommunication::class => CustomerCommunicationPolicy::class, // <-- Add this line
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(CustomerCommunication::class, CustomerCommunicationPolicy::class);
        Gate::policy(AiModelTest::class, AiModelTestPolicy::class);
        Gate::policy(AiMeasurementAnalysis::class, AiMeasurementAnalysisPolicy::class);

        // Define the super-admin gate
        Gate::define('super-admin', function ($user) {
            return $user && $user->is_super_admin;
        });

        // Global Gate::before hook — admins bypass role checks only within their own company;
        // super admins bypass everywhere.
        Gate::before(function ($user, $ability) {
            if (!$user) {
                return null;
            }

            if ($user->is_super_admin) {
                return true;
            }

            // Admin bypass only within their own company context
            if ($user->role === 'admin') {
                return null; // Let policies handle company-scoped checks
            }

            return null;
        });
    }
}